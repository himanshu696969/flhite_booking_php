<?php
session_start();
$host='localhost';$user='root';$pass='';$db='my_db';
$conn=mysqli_connect($host,$user,$pass,$db);
if(!$conn) die('DB connection failed: '.mysqli_connect_error());

$ride_id = isset($_GET['ride_id']) ? (int)$_GET['ride_id'] : 0;
if ($ride_id <= 0) die('Invalid ride selected.');

$ride_q = mysqli_query($conn, "SELECT * FROM rapido WHERE id = $ride_id");
if (!$ride_q || mysqli_num_rows($ride_q) == 0) die('Ride not found.');
$ride = mysqli_fetch_assoc($ride_q);

$message='';
if ($_SERVER['REQUEST_METHOD']==='POST'){
    $user_name = mysqli_real_escape_string($conn, $_POST['user_name'] ?? ($_SESSION['email'] ?? 'Guest'));
    $email = mysqli_real_escape_string($conn, $_POST['email'] ?? ($_SESSION['email'] ?? ''));
    $phone = mysqli_real_escape_string($conn, $_POST['phone'] ?? ($_SESSION['phone'] ?? ''));
    $distance = isset($_POST['distance']) ? max(1,(int)$_POST['distance']) : 10;
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method'] ?? 'online');

    if ($ride['available'] <= 0) {
        $message = '❌ No vehicles available.';
    } else {
        $amount = isset($ride['price_per_km']) ? round($ride['price_per_km'] * $distance,2) : 100.00;
        $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : NULL;
        $insert = "INSERT INTO bookings (user_id, user_name, email, phone, service_type, service_id, amount, payment_method, status) VALUES (" .
                  ($user_id===NULL? 'NULL' : $user_id) . ", '" .$user_name ."', '".$email."', '".$phone."', 'ride', $ride_id, $amount, '".$payment_method."', 'paid')";
        if (mysqli_query($conn,$insert)){
            mysqli_query($conn, "UPDATE rapido SET available = available - 1 WHERE id = $ride_id AND available > 0");
            $message = '✅ Ride booked! Booking id: ' . mysqli_insert_id($conn);
        } else {
            $message = '❌ Booking failed: ' . mysqli_error($conn);
        }
    }
    $ride_q = mysqli_query($conn, "SELECT * FROM rapido WHERE id = $ride_id");
    $ride = mysqli_fetch_assoc($ride_q);
}

mysqli_close($conn);
?>

<!doctype html>
<html>
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Book Ride</title>
<link rel="stylesheet" href="styles.css">
</head>
<body>
<div class="container">
    <h2>Book Ride: <?php echo htmlspecialchars($ride['provider']); ?> — <?php echo htmlspecialchars($ride['city']); ?> (<?php echo htmlspecialchars($ride['vehicle_type']); ?>)</h2>
    <p><strong>Price/km:</strong> ₹<?php echo isset($ride['price_per_km'])?number_format($ride['price_per_km'],2):'N/A'; ?> &nbsp; <strong>Available:</strong> <?php echo htmlspecialchars($ride['available']); ?></p>

    <?php if ($message): ?><div style="padding:10px;border-radius:8px;margin:12px 0;background:#f1f1f1"><?php echo $message; ?></div><?php endif; ?>

    <form method="POST">
        <div class="field"><div class="label">Full name</div><input type="text" name="user_name" required style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd" value="<?php echo isset($_SESSION['email'])?htmlspecialchars($_SESSION['email']):'';?>"></div>
        <div class="field"><div class="label">Email</div><input type="email" name="email" required style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd" value="<?php echo isset($_SESSION['email'])?htmlspecialchars($_SESSION['email']):'';?>"></div>
        <div class="field"><div class="label">Phone</div><input type="text" name="phone" required style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd" value="<?php echo isset($_SESSION['phone'])?htmlspecialchars($_SESSION['phone']):'';?>"></div>
        <div class="field"><div class="label">Distance (km)</div><input type="number" name="distance" min="1" value="10" style="width:120px;padding:10px;border-radius:6px;border:1px solid #ddd"></div>
        <div class="field"><div class="label">Payment method</div><select name="payment_method" style="padding:10px;border-radius:6px;border:1px solid #ddd"><option value="card">Card</option><option value="upi">UPI</option><option value="cod">Cash</option></select></div>
        <button class="btn" type="submit">Confirm Booking</button>
    </form>
    <p style="margin-top:12px"><a href="rapido.php">← Back to Rides</a></p>
</div>
</body>
</html>