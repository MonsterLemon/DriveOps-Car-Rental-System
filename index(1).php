
PHP icon
index

<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();

// InfinityFree Online Database Configuration
$host = "sql111.infinityfree.com";
$user = "if0_43560674";
$pass = "cqZVcQkf0hM6";
$db   = "if0_43560674_car_rental_db";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Disable strict ONLY_FULL_GROUP_BY mode on shared hosting
$conn->query("SET sql_mode=(SELECT REPLACE(@@sql_mode,'ONLY_FULL_GROUP_BY',''))");

// Helper to safely fetch single count/sum without crashing
function fetch_val($conn, $sql, $key, $default = 0) {
    $res = $conn->query($sql);
    if ($res && $row = $res->fetch_assoc()) {
        return $row[$key] ?? $default;
    }
    return $default;
}

$msg = "";
$error = "";

// ---------------------------------------------------------
// 1. LOGOUT HANDLER
// ---------------------------------------------------------
if (isset($_GET['logout'])) {
    $_SESSION = array();
    session_destroy();
    header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
    exit();
}

// ---------------------------------------------------------
// 2. AUTHENTICATION (LOGIN / REGISTER)
// ---------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['auth_action'])) {
    $auth_action = $_POST['auth_action'];

    if ($auth_action === 'admin_login') {
        $admin_user = trim($_POST['admin_user']);
        $password = $_POST['password'];

        if ($admin_user === 'ADMIN305' && $password === '305CAR') {
            $_SESSION['role'] = 'admin';
            $_SESSION['emp_id'] = 501;
            $_SESSION['user_name'] = 'ADMIN305';
        } else {
            $error = "Invalid Admin Username or Password!";
        }
    } elseif ($auth_action === 'user_login') {
        $license = $conn->real_escape_string($_POST['license']);
        $res = $conn->query("SELECT * FROM CUSTOMER WHERE Driving_Licence = '$license'");
        if ($res && $res->num_rows > 0) {
            $cust = $res->fetch_assoc();
            $_SESSION['role'] = 'user';
            $_SESSION['cust_id'] = $cust['CustID'];
            $_SESSION['user_name'] = $cust['Name'];
        } else {
            $error = "Driving Licence not found! Please create a new account or make sure SQL tables are imported.";
        }
    } elseif ($auth_action === 'user_register') {
        $name = $conn->real_escape_string($_POST['name']);
        $address = $conn->real_escape_string($_POST['address']);
        $license = $conn->real_escape_string($_POST['license']);
        $phone = $conn->real_escape_string($_POST['phone']);

        $cust_id = fetch_val($conn, "SELECT IFNULL(MAX(CustID), 0) + 1 AS next_id FROM CUSTOMER", "next_id", 1);

        $q1 = $conn->query("INSERT INTO CUSTOMER (CustID, Name, Address, Driving_Licence) VALUES ($cust_id, '$name', '$address', '$license')");
        if ($q1) {
            $conn->query("INSERT INTO CUSTOMER_CONTACTNO (ContactNo, CustID) VALUES ('$phone', $cust_id)");
            $_SESSION['role'] = 'user';
            $_SESSION['cust_id'] = $cust_id;
            $_SESSION['user_name'] = $name;
        } else {
            $error = "Registration failed: " . $conn->error;
        }
    }
}

// ---------------------------------------------------------
// 3. USER ACTIONS (BOOK CAR + CUSTOMER PAYMENT)
// ---------------------------------------------------------
if (isset($_SESSION['role']) && $_SESSION['role'] === 'user' && $_SERVER["REQUEST_METHOD"] == "POST") {
    $cust_id = (int)$_SESSION['cust_id'];

    if (isset($_POST['book_car'])) {
        $vehicle_id = (int)$_POST['vehicle_id'];
        $pickup_date = $_POST['pickup_date'];
        $return_date = $_POST['return_date'];
        $pickup_loc = $conn->real_escape_string($_POST['pickup_location']);
        $reserve_date = date('Y-m-d');

        $reserve_id = fetch_val($conn, "SELECT IFNULL(MAX(ReserveID), 1000) + 1 AS next_id FROM RESERVATION", "next_id", 1001);
        $emp_id = 501;

        $ins = $conn->query("INSERT INTO RESERVATION (ReserveID, ReserveDate, PickupDate, ReturnDate, Pickup_Location, Cancelation_Details, CustID, VehicleID, EmpID) 
                      VALUES ($reserve_id, '$reserve_date', '$pickup_date', '$return_date', '$pickup_loc', NULL, $cust_id, $vehicle_id, $emp_id)");
        if ($ins) {
            $conn->query("UPDATE VEHICLE SET VehicleCondition = 'On Road' WHERE VehicleID = $vehicle_id");
            $msg = "Reservation Confirmed! Booking ID: #$reserve_id. You can complete your payment below.";
        } else {
            $error = "Booking error: " . $conn->error;
        }
    } elseif (isset($_POST['user_pay_now'])) {
        $res_id = (int)$_POST['reserve_id'];
        $amount = (float)$_POST['amount'];
        $method = $conn->real_escape_string($_POST['pay_method']);
        $paydate = date('Y-m-d');

        $res_q = $conn->query("SELECT EmpID, VehicleID FROM RESERVATION WHERE ReserveID = $res_id AND CustID = $cust_id");
        if ($res_q && $res_info = $res_q->fetch_assoc()) {
            $ex_q = $conn->query("SELECT RentID FROM RENT WHERE ReserveID = $res_id");
            if ($ex_q && $existing_rent = $ex_q->fetch_assoc()) {
                $rent_id = (int)$existing_rent['RentID'];
                $conn->query("UPDATE RENT SET DownPay = DownPay + $amount, PayMethod = '$method' WHERE RentID = $rent_id");
                $conn->query("INSERT IGNORE INTO RENT_PAYDATE (PayDate, RentID) VALUES ('$paydate', $rent_id)");
            } else {
                $rent_id = fetch_val($conn, "SELECT IFNULL(MAX(RentID), 9000) + 1 AS next_id FROM RENT", "next_id", 9001);
                $emp_id = $res_info['EmpID'];
                $veh_id = $res_info['VehicleID'];

                $conn->query("INSERT INTO RENT (RentID, DownPay, PayMethod, Refund, Damage_Compensation, ReserveID, EmpID, VehicleID) 
                              VALUES ($rent_id, $amount, '$method', 0.00, 0.00, $res_id, $emp_id, $veh_id)");
                $conn->query("INSERT INTO RENT_PAYDATE (PayDate, RentID) VALUES ('$paydate', $rent_id)");
            }
            $msg = "Payment of $" . number_format($amount, 2) . " via $method received! Receipt ID: #TX-$rent_id.";
        }
    }
}

// ---------------------------------------------------------
// 4. ADMIN ACTIONS (ADD CAR, UPDATE STATUS, PAYMENT & ADJUSTMENTS)
// ---------------------------------------------------------
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin' && $_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_vehicle'])) {
        $vid = (int)$_POST['vehicle_id'];
        $model = $conn->real_escape_string($_POST['model']);
        $plate = $conn->real_escape_string($_POST['plate']);
        $mileage = (int)$_POST['mileage'];
        $price = (float)$_POST['price'];
        $cond = $conn->real_escape_string($_POST['condition']);

        if ($conn->query("INSERT INTO VEHICLE (VehicleID, Model, PlateNo, Mileage, DailyPrice, VehicleCondition) VALUES ($vid, '$model', '$plate', $mileage, $price, '$cond')")) {
            $msg = "New vehicle added successfully!";
        } else {
            $error = "Error adding vehicle: " . $conn->error;
        }
    } elseif (isset($_POST['update_status'])) {
        $vid = (int)$_POST['vehicle_id'];
        $new_cond = $conn->real_escape_string($_POST['new_condition']);
        $conn->query("UPDATE VEHICLE SET VehicleCondition = '$new_cond' WHERE VehicleID = $vid");
        $msg = "Vehicle #$vid status updated to $new_cond.";
    } elseif (isset($_POST['add_payment'])) {
        $res_id = (int)$_POST['reserve_id'];
        $downpay = (float)$_POST['downpay'];
        $method = $conn->real_escape_string($_POST['pay_method']);
        $damage = (float)$_POST['damage'];
        $refund = (float)$_POST['refund'];
        $paydate = date('Y-m-d');

        $res_q = $conn->query("SELECT EmpID, VehicleID FROM RESERVATION WHERE ReserveID = $res_id");
        if ($res_q && $res_info = $res_q->fetch_assoc()) {
            $ex_q = $conn->query("SELECT RentID FROM RENT WHERE ReserveID = $res_id");
            if ($ex_q && $existing_rent = $ex_q->fetch_assoc()) {
                $rent_id = (int)$existing_rent['RentID'];
                $conn->query("UPDATE RENT SET DownPay = DownPay + $downpay, PayMethod = '$method', Damage_Compensation = Damage_Compensation + $damage, Refund = Refund + $refund WHERE RentID = $rent_id");
                $conn->query("INSERT IGNORE INTO RENT_PAYDATE (PayDate, RentID) VALUES ('$paydate', $rent_id)");
            } else {
                $rent_id = fetch_val($conn, "SELECT IFNULL(MAX(RentID), 9000) + 1 AS next_id FROM RENT", "next_id", 9001);
                $emp_id = (int)$_SESSION['emp_id'];
                $veh_id = $res_info['VehicleID'];

                $conn->query("INSERT INTO RENT (RentID, DownPay, PayMethod, Refund, Damage_Compensation, ReserveID, EmpID, VehicleID) 
                              VALUES ($rent_id, $downpay, '$method', $refund, $damage, $res_id, $emp_id, $veh_id)");
                $conn->query("INSERT INTO RENT_PAYDATE (PayDate, RentID) VALUES ('$paydate', $rent_id)");
            }
            $msg = "Payment & adjustment recorded under Rent ID #TX-$rent_id!";
        }
    }
}

$role = $_SESSION['role'] ?? 'guest';

// Check if tables exist when logged in
$tables_missing = false;
if ($role !== 'guest') {
    $chk = $conn->query("SHOW TABLES LIKE 'VEHICLE'");
    if (!$chk || $chk->num_rows === 0) {
        $tables_missing = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DriveOps - Car Rental Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-slate-100 text-slate-800 font-sans min-h-screen">

<?php if ($tables_missing): ?>
    <div class="min-h-screen flex items-center justify-center p-6">
        <div class="max-w-lg w-full bg-white p-8 rounded-2xl shadow-lg border border-rose-200 text-center space-y-4">
            <h2 class="text-xl font-bold text-rose-600">Database Tables Not Found!</h2>
            <p class="text-sm text-slate-600">
                Your database <strong>if0_43560674_car_rental_db</strong> is connected, but the SQL tables (<code>CUSTOMER</code>, <code>VEHICLE</code>, etc.) have not been imported yet.
            </p>
            <p class="text-xs text-slate-500">
                Go to InfinityFree cPanel &rarr; <strong>phpMyAdmin</strong> &rarr; Select <code>if0_43560674_car_rental_db</code> &rarr; Click <strong>Import</strong> &rarr; Upload <code>car_rental_db.sql</code>.
            </p>
            <a href="?logout=1" class="inline-block bg-slate-900 text-white px-5 py-2 rounded-lg text-sm font-semibold">Back to Login</a>
        </div>
    </div>

<?php elseif ($role === 'guest'): ?>
    <!-- ========================================================= -->
    <!-- VIEW 1: UNIFIED LOGIN & REGISTRATION GATEWAY              -->
    <!-- ========================================================= -->
    <div class="bg-slate-900 min-h-screen flex items-center justify-center p-6">
        <div class="max-w-4xl w-full bg-white rounded-2xl shadow-2xl overflow-hidden grid grid-cols-1 md:grid-cols-2">
            
            <div class="p-8 bg-slate-50 border-r border-slate-200">
                <span class="text-xs font-bold uppercase tracking-wider text-blue-600 bg-blue-100 px-2.5 py-1 rounded">Customer Portal</span>
                <h2 class="text-2xl font-bold text-slate-800 mt-2">Rent a Car</h2>
                <p class="text-sm text-slate-500 mb-5">Sign in with your Driving Licence or create an account.</p>

                <?php if ($error): ?>
                    <div class="mb-4 p-3 bg-rose-100 text-rose-700 text-xs rounded font-medium"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST" autocomplete="off" class="space-y-3 mb-6 pb-6 border-b border-slate-200">
                    <input type="hidden" name="auth_action" value="user_login">
                    <label class="block text-xs font-bold uppercase text-slate-600">Existing Customer Login</label>
                    <input type="text" name="license" required placeholder="Enter Driving Licence" autocomplete="off" class="w-full border rounded-lg px-3 py-2 text-sm">
                    <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-lg text-sm font-semibold hover:bg-blue-700">Login as Customer</button>
                </form>

                <form method="POST" autocomplete="off" class="space-y-3">
                    <input type="hidden" name="auth_action" value="user_register">
                    <label class="block text-xs font-bold uppercase text-slate-600">New Customer Registration</label>
                    <input type="text" name="name" required placeholder="Full Name" autocomplete="off" class="w-full border rounded-lg px-3 py-2 text-sm">
                    <input type="text" name="phone" required placeholder="Phone Number" autocomplete="off" class="w-full border rounded-lg px-3 py-2 text-sm">
                    <input type="text" name="address" required placeholder="Address" autocomplete="off" class="w-full border rounded-lg px-3 py-2 text-sm">
                    <input type="text" name="license" required placeholder="Driving Licence No" autocomplete="off" class="w-full border rounded-lg px-3 py-2 text-sm">
                    <button type="submit" class="w-full bg-emerald-600 text-white py-2 rounded-lg text-sm font-semibold hover:bg-emerald-700">Create Account & Enter</button>
                </form>
            </div>

            <div class="p-8 flex flex-col justify-center bg-white">
                <div class="mb-6">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-700 bg-slate-200 px-2.5 py-1 rounded">Staff & Admin</span>
                    <h2 class="text-2xl font-bold text-slate-800 mt-2">DriveOps Admin</h2>
                    <p class="text-sm text-slate-500">Enter admin credentials to manage fleet and revenue.</p>
                </div>

                <form method="POST" autocomplete="off" class="space-y-4">
                    <input type="hidden" name="auth_action" value="admin_login">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Admin Username</label>
                        <input type="text" name="admin_user" required placeholder="Enter Admin ID" autocomplete="new-password" class="w-full border rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Password</label>
                        <input type="password" name="password" required placeholder="Enter Password" autocomplete="new-password" class="w-full border rounded-lg px-3 py-2 text-sm">
                    </div>
                    <button type="submit" class="w-full bg-slate-900 text-white py-2.5 rounded-lg text-sm font-semibold hover:bg-slate-800">Login to Admin Dashboard</button>
                </form>
            </div>
        </div>
    </div>

<?php elseif ($role === 'user'): ?>
    <!-- ========================================================= -->
    <!-- VIEW 2: CUSTOMER BOOKING & PAYMENT PORTAL                 -->
    <!-- ========================================================= -->
    <?php
    $cust_id = (int)$_SESSION['cust_id'];
    $available_cars = $conn->query("SELECT * FROM VEHICLE WHERE VehicleCondition = 'Available'");
    $my_bookings = $conn->query("
        SELECT r.ReserveID, v.Model, v.PlateNo, v.DailyPrice, r.PickupDate, r.ReturnDate, r.Pickup_Location,
               GREATEST(DATEDIFF(r.ReturnDate, r.PickupDate), 1) AS TotalDays,
               (GREATEST(DATEDIFF(r.ReturnDate, r.PickupDate), 1) * v.DailyPrice) AS TotalBill,
               IFNULL(rt.DownPay, 0) AS PaidAmount,
               IFNULL(rt.Damage_Compensation, 0) AS DamageFee,
               IFNULL(rt.Refund, 0) AS RefundAmount,
               rt.PayMethod, rt.RentID
        FROM RESERVATION r
        JOIN VEHICLE v ON r.VehicleID = v.VehicleID
        LEFT JOIN RENT rt ON r.ReserveID = rt.ReserveID
        WHERE r.CustID = $cust_id
        ORDER BY r.ReserveID DESC
    ");
    ?>
    <nav class="bg-blue-700 text-white px-6 py-4 flex justify-between items-center shadow">
        <h1 class="text-xl font-bold">DriveOps Customer Portal</h1>
        <div class="flex items-center space-x-4">
            <span class="text-sm">Welcome, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
            <a href="?logout=1" class="bg-rose-600 text-white px-3.5 py-1.5 rounded text-xs font-semibold hover:bg-rose-700">Logout</a>
        </div>
    </nav>

    <div class="max-w-6xl mx-auto p-6 space-y-8">
        <?php if ($msg): ?>
            <div class="bg-emerald-100 border border-emerald-400 text-emerald-800 px-4 py-3 rounded font-medium"><?= $msg ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="bg-rose-100 border border-rose-400 text-rose-800 px-4 py-3 rounded font-medium"><?= $error ?></div>
        <?php endif; ?>

        <div>
            <h2 class="text-xl font-bold mb-4">Available Vehicles for Rent</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <?php if ($available_cars && $available_cars->num_rows > 0): ?>
                    <?php while($car = $available_cars->fetch_assoc()): ?>
                        <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200 flex flex-col justify-between">
                            <div>
                                <span class="text-xs font-bold uppercase px-2 py-1 bg-emerald-100 text-emerald-700 rounded">Available</span>
                                <h3 class="text-lg font-bold mt-2"><?= htmlspecialchars($car['Model']) ?></h3>
                                <p class="text-sm text-slate-500">Plate: <?= htmlspecialchars($car['PlateNo']) ?> | Mileage: <?= $car['Mileage'] ?> km</p>
                            </div>
                            <div class="mt-4 pt-4 border-t flex justify-between items-center">
                                <span class="text-xl font-bold text-blue-700">$<?= $car['DailyPrice'] ?><span class="text-xs text-slate-500">/day</span></span>
                                <a href="#book-now" onclick="document.getElementById('vehicle_select').value='<?= $car['VehicleID'] ?>'; calcEstimate();" class="bg-blue-600 text-white px-3 py-1.5 rounded text-sm hover:bg-blue-700">Book Now</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-slate-500 col-span-3">No vehicles currently available.</p>
                <?php endif; ?>
            </div>
        </div>

        <div id="book-now" class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-bold">Make a New Reservation</h2>
                <span id="est_badge" class="text-sm font-bold text-blue-700 bg-blue-50 px-3 py-1 rounded-full">Estimated Total: $0.00</span>
            </div>
            <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Select Vehicle</label>
                    <select name="vehicle_id" id="vehicle_select" onchange="calcEstimate()" required class="w-full border rounded px-3 py-2">
                        <?php
                        $cars_dd = $conn->query("SELECT VehicleID, Model, DailyPrice FROM VEHICLE WHERE VehicleCondition = 'Available'");
                        if ($cars_dd) {
                            while($c = $cars_dd->fetch_assoc()) {
                                echo "<option value='{$c['VehicleID']}' data-price='{$c['DailyPrice']}'>{$c['Model']} (\${$c['DailyPrice']}/day)</option>";
                            }
                        }
                        ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Pickup Location</label>
                    <input type="text" name="pickup_location" required class="w-full border rounded px-3 py-2" placeholder="e.g. Gulshan Branch">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Pickup Date</label>
                    <input type="date" name="pickup_date" id="pickup_date" onchange="calcEstimate()" required class="w-full border rounded px-3 py-2">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Return Date</label>
                    <input type="date" name="return_date" id="return_date" onchange="calcEstimate()" required class="w-full border rounded px-3 py-2">
                </div>
                <div class="md:col-span-2">
                    <button type="submit" name="book_car" class="w-full bg-blue-600 text-white font-bold py-2.5 rounded hover:bg-blue-700">Confirm Booking</button>
                </div>
            </form>
        </div>

        <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
            <h2 class="text-lg font-bold mb-4">My Bookings, Billing & Online Payment</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 border-b">
                        <tr>
                            <th class="p-2.5">Reserve ID</th>
                            <th class="p-2.5">Vehicle</th>
                            <th class="p-2.5">Duration</th>
                            <th class="p-2.5">Total Bill</th>
                            <th class="p-2.5">Paid</th>
                            <th class="p-2.5">Due Balance</th>
                            <th class="p-2.5">Pay Online</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php if ($my_bookings): ?>
                            <?php while($b = $my_bookings->fetch_assoc()): ?>
                                <?php
                                    $total_payable = $b['TotalBill'] + $b['DamageFee'];
                                    $due = max($total_payable - $b['PaidAmount'], 0);
                                ?>
                                <tr>
                                    <td class="p-2.5 font-bold">#<?= $b['ReserveID'] ?></td>
                                    <td class="p-2.5">
                                        <div class="font-medium"><?= htmlspecialchars($b['Model']) ?></div>
                                        <div class="text-xs text-slate-500"><?= $b['PickupDate'] ?> to <?= $b['ReturnDate'] ?></div>
                                    </td>
                                    <td class="p-2.5"><?= $b['TotalDays'] ?> day(s)</td>
                                    <td class="p-2.5 font-semibold">$<?= number_format($total_payable, 2) ?></td>
                                    <td class="p-2.5 text-emerald-700 font-semibold">
                                        $<?= number_format($b['PaidAmount'], 2) ?>
                                        <?php if($b['PayMethod']): ?>
                                            <span class="block text-xs text-slate-400">via <?= htmlspecialchars($b['PayMethod']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-2.5 font-bold <?= $due > 0 ? 'text-rose-600' : 'text-emerald-600' ?>">
                                        $<?= number_format($due, 2) ?>
                                    </td>
                                    <td class="p-2.5">
                                        <?php if ($due > 0): ?>
                                            <form method="POST" class="flex items-center space-x-1.5">
                                                <input type="hidden" name="reserve_id" value="<?= $b['ReserveID'] ?>">
                                                <input type="number" step="0.01" max="<?= $due ?>" name="amount" value="<?= $due ?>" required class="w-24 border rounded px-2 py-1 text-xs">
                                                <select name="pay_method" class="border rounded px-2 py-1 text-xs">
                                                    <option value="bKash">bKash</option>
                                                    <option value="Nagad">Nagad</option>
                                                    <option value="Credit Card">Card</option>
                                                    <option value="Cash">Cash</option>
                                                </select>
                                                <button type="submit" name="user_pay_now" class="bg-emerald-600 text-white px-2.5 py-1 rounded text-xs font-semibold hover:bg-emerald-700">Pay</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 text-xs font-semibold">Paid in Full</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function calcEstimate() {
            const sel = document.getElementById('vehicle_select');
            const pDate = document.getElementById('pickup_date').value;
            const rDate = document.getElementById('return_date').value;
            const badge = document.getElementById('est_badge');
            if (!sel.options.length || !pDate || !rDate) return;
            const price = parseFloat(sel.options[sel.selectedIndex].getAttribute('data-price')) || 0;
            const d1 = new Date(pDate);
            const d2 = new Date(rDate);
            const diffDays = Math.max(Math.ceil((d2 - d1) / (1000 * 60 * 60 * 24)), 1);
            badge.innerText = `Estimated Total (${diffDays} days): $${(diffDays * price).toFixed(2)}`;
        }
    </script>

<?php elseif ($role === 'admin'): ?>
    <!-- ========================================================= -->
    <!-- VIEW 3: ADMIN ANALYTICS & CONTROL DASHBOARD               -->
    <!-- ========================================================= -->
    <?php
    $active_rentals = fetch_val($conn, "SELECT COUNT(*) AS total FROM VEHICLE WHERE VehicleCondition = 'On Road'", "total", 0);
    $total_reservations = fetch_val($conn, "SELECT COUNT(*) AS total FROM RESERVATION WHERE Cancelation_Details IS NULL", "total", 0);
    $available_cars = fetch_val($conn, "SELECT COUNT(*) AS total FROM VEHICLE WHERE VehicleCondition = 'Available'", "total", 0);
    $total_cars = fetch_val($conn, "SELECT COUNT(*) AS total FROM VEHICLE", "total", 0);
    $total_revenue = fetch_val($conn, "SELECT IFNULL(SUM(DownPay + Damage_Compensation - Refund), 0) AS revenue FROM RENT", "revenue", 0);

    $vehicles = $conn->query("SELECT * FROM VEHICLE");
    $payment_logs = $conn->query("
        SELECT rt.RentID, rt.ReserveID, c.Name AS CustomerName, v.Model,
               (GREATEST(DATEDIFF(r.ReturnDate, r.PickupDate), 1) * v.DailyPrice) AS TotalBill,
               rt.DownPay, rt.Damage_Compensation, rt.Refund, rt.PayMethod,
               GROUP_CONCAT(rp.PayDate ORDER BY rp.PayDate DESC SEPARATOR ', ') AS PayDates
        FROM RENT rt
        JOIN RESERVATION r ON rt.ReserveID = r.ReserveID
        JOIN CUSTOMER c ON r.CustID = c.CustID
        JOIN VEHICLE v ON rt.VehicleID = v.VehicleID
        LEFT JOIN RENT_PAYDATE rp ON rt.RentID = rp.RentID
        GROUP BY rt.RentID
        ORDER BY rt.RentID DESC
    ");
    ?>
    <nav class="bg-slate-900 text-white px-6 py-4 flex justify-between items-center sticky top-0 z-10">
        <h1 class="text-xl font-bold text-blue-400">DriveOps <span class="text-white font-normal text-sm">| Admin Control & Analytics</span></h1>
        <div class="flex items-center space-x-4">
            <span class="text-sm">Logged in as: <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
            <a href="?logout=1" class="bg-rose-600 px-3.5 py-1.5 rounded text-xs font-semibold hover:bg-rose-700">Logout</a>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto p-6 space-y-6">
        <?php if ($msg): ?>
            <div class="bg-emerald-100 border border-emerald-400 text-emerald-800 px-4 py-3 rounded font-medium"><?= $msg ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="bg-rose-100 border border-rose-400 text-rose-800 px-4 py-3 rounded font-medium"><?= $error ?></div>
        <?php endif; ?>

        <!-- KPI Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="bg-white p-5 rounded-xl shadow-sm border">
                <p class="text-sm text-slate-500 font-medium">Active Rentals</p>
                <h2 class="text-3xl font-bold mt-1"><?= $active_rentals ?> <span class="text-xs font-normal text-blue-600">On Road</span></h2>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border">
                <p class="text-sm text-slate-500 font-medium">Total Reservations</p>
                <h2 class="text-3xl font-bold mt-1"><?= $total_reservations ?></h2>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border">
                <p class="text-sm text-slate-500 font-medium">Available Fleet</p>
                <h2 class="text-3xl font-bold mt-1"><?= $available_cars ?> / <?= $total_cars ?></h2>
            </div>
            <div class="bg-white p-5 rounded-xl shadow-sm border">
                <p class="text-sm text-slate-500 font-medium">Total Net Revenue</p>
                <h2 class="text-3xl font-bold text-emerald-600 mt-1">$<?= number_format((float)$total_revenue, 2) ?></h2>
            </div>
        </div>

        <!-- Admin Actions -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white p-5 rounded-xl shadow-sm border">
                <h2 class="text-base font-bold mb-3">Add New Vehicle to Fleet</h2>
                <form method="POST" class="grid grid-cols-2 gap-3 text-sm">
                    <input type="number" name="vehicle_id" placeholder="Vehicle ID (e.g. 106)" required class="border rounded px-3 py-2">
                    <input type="text" name="model" placeholder="Model (e.g. 2025 Audi A4)" required class="border rounded px-3 py-2">
                    <input type="text" name="plate" placeholder="Plate No (DHK-GA-XX)" required class="border rounded px-3 py-2">
                    <input type="number" name="mileage" placeholder="Mileage (km)" required class="border rounded px-3 py-2">
                    <input type="number" step="0.01" name="price" placeholder="Daily Price ($)" required class="border rounded px-3 py-2">
                    <select name="condition" class="border rounded px-3 py-2">
                        <option value="Available">Available</option>
                        <option value="In Maintenance">In Maintenance</option>
                    </select>
                    <button type="submit" name="add_vehicle" class="col-span-2 bg-slate-900 text-white py-2 rounded font-semibold hover:bg-slate-800">Add Vehicle</button>
                </form>
            </div>

            <div class="bg-white p-5 rounded-xl shadow-sm border">
                <h2 class="text-base font-bold mb-3">Record Payment / Damage / Refund</h2>
                <form method="POST" class="grid grid-cols-2 gap-3 text-sm">
                    <select name="reserve_id" required class="border rounded px-3 py-2 col-span-2">
                        <option value="">-- Select Reservation ID --</option>
                        <?php
                        $res_list = $conn->query("SELECT r.ReserveID, c.Name, v.Model FROM RESERVATION r JOIN CUSTOMER c ON r.CustID=c.CustID JOIN VEHICLE v ON r.VehicleID=v.VehicleID ORDER BY r.ReserveID DESC");
                        if ($res_list) {
                            while($rl = $res_list->fetch_assoc()) {
                                echo "<option value='{$rl['ReserveID']}'>#{$rl['ReserveID']} - {$rl['Name']} ({$rl['Model']})</option>";
                            }
                        }
                        ?>
                    </select>
                    <input type="number" step="0.01" name="downpay" value="0" placeholder="Add Payment ($)" required class="border rounded px-3 py-2">
                    <select name="pay_method" class="border rounded px-3 py-2">
                        <option value="Cash">Cash</option>
                        <option value="Credit Card">Credit Card</option>
                        <option value="bKash">bKash</option>
                        <option value="Nagad">Nagad</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                    </select>
                    <input type="number" step="0.01" name="damage" value="0" placeholder="Add Damage Fee ($)" class="border rounded px-3 py-2">
                    <input type="number" step="0.01" name="refund" value="0" placeholder="Add Refund ($)" class="border rounded px-3 py-2">
                    <button type="submit" name="add_payment" class="col-span-2 bg-emerald-600 text-white py-2 rounded font-semibold hover:bg-emerald-700">Save Transaction</button>
                </form>
            </div>
        </div>

        <!-- Complete Payment Ledger -->
        <div class="bg-white p-5 rounded-xl shadow-sm border">
            <h2 class="text-base font-bold mb-3">Complete Payment Ledger & Billing Audit</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 border-b">
                        <tr>
                            <th class="p-2.5">Rent ID</th>
                            <th class="p-2.5">Customer & Vehicle</th>
                            <th class="p-2.5">Base Bill</th>
                            <th class="p-2.5">Paid</th>
                            <th class="p-2.5">Damage</th>
                            <th class="p-2.5">Refund</th>
                            <th class="p-2.5">Due</th>
                            <th class="p-2.5">Method & Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php if ($payment_logs): ?>
                            <?php while($p = $payment_logs->fetch_assoc()): ?>
                                <?php
                                    $due_amt = max(($p['TotalBill'] + $p['Damage_Compensation']) - $p['DownPay'], 0);
                                ?>
                                <tr class="hover:bg-slate-50">
                                    <td class="p-2.5 font-bold">#TX-<?= $p['RentID'] ?> <span class="text-xs font-normal text-slate-400">(#<?= $p['ReserveID'] ?>)</span></td>
                                    <td class="p-2.5">
                                        <div class="font-medium"><?= htmlspecialchars($p['CustomerName']) ?></div>
                                        <div class="text-xs text-slate-500"><?= htmlspecialchars($p['Model']) ?></div>
                                    </td>
                                    <td class="p-2.5">$<?= number_format($p['TotalBill'], 2) ?></td>
                                    <td class="p-2.5 font-semibold text-emerald-700">$<?= number_format($p['DownPay'], 2) ?></td>
                                    <td class="p-2.5 text-amber-700">$<?= number_format($p['Damage_Compensation'], 2) ?></td>
                                    <td class="p-2.5 text-blue-700">$<?= number_format($p['Refund'], 2) ?></td>
                                    <td class="p-2.5 font-bold <?= $due_amt > 0 ? 'text-rose-600' : 'text-emerald-600' ?>">
                                        $<?= number_format($due_amt, 2) ?>
                                    </td>
                                    <td class="p-2.5">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-xs font-semibold"><?= htmlspecialchars($p['PayMethod']) ?></span>
                                        <div class="text-xs text-slate-400 mt-0.5"><?= $p['PayDates'] ?></div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Fleet Status + Revenue Chart -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-white p-5 rounded-xl shadow-sm border">
                <h2 class="text-base font-bold mb-3">Manage Fleet Status</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 border-b">
                            <tr>
                                <th class="p-2">ID</th>
                                <th class="p-2">Model</th>
                                <th class="p-2">Price</th>
                                <th class="p-2">Status</th>
                                <th class="p-2">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php if ($vehicles): ?>
                                <?php while($v = $vehicles->fetch_assoc()): ?>
                                    <tr>
                                        <td class="p-2 font-bold"><?= $v['VehicleID'] ?></td>
                                        <td class="p-2"><?= htmlspecialchars($v['Model']) ?></td>
                                        <td class="p-2">$<?= $v['DailyPrice'] ?></td>
                                        <td class="p-2 font-semibold"><?= htmlspecialchars($v['VehicleCondition']) ?></td>
                                        <td class="p-2">
                                            <form method="POST" class="flex space-x-2">
                                                <input type="hidden" name="vehicle_id" value="<?= $v['VehicleID'] ?>">
                                                <select name="new_condition" class="border rounded px-2 py-1 text-xs">
                                                    <option value="Available">Available</option>
                                                    <option value="On Road">On Road</option>
                                                    <option value="In Maintenance">In Maintenance</option>
                                                </select>
                                                <button type="submit" name="update_status" class="bg-blue-600 text-white px-2.5 py-1 rounded text-xs">Update</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white p-5 rounded-xl shadow-sm border">
                <h2 class="text-base font-bold mb-3">Weekly Revenue Chart</h2>
                <canvas id="revenueChart" height="220"></canvas>
            </div>
        </div>
    </div>

    <script>
        const ctx = document.getElementById('revenueChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Day 1', 'Day 2', 'Day 3', 'Day 4', 'Day 5', 'Day 6', 'Day 7'],
                datasets: [{
                    label: 'Revenue ($)',
                    data: [330, 250, 185, 340, 410, 290, 520],
                    backgroundColor: '#3b82f6',
                    borderRadius: 6
                }]
            },
            options: { responsive: true, plugins: { legend: { display: false } } }
        });
    </script>
<?php endif; ?>

</body>
</html>
<?php $conn->close(); ?>

