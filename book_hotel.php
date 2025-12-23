<?php
session_start();

$host = 'localhost'; $user = 'root'; $pass = ''; $db = 'my_db';
$conn = mysqli_connect($host,$user,$pass,$db);
if (!$conn) die('DB connection failed: '.mysqli_connect_error());

$hotel_id = isset($_GET['hotel_id']) ? (int)$_GET['hotel_id'] : 0;
if ($hotel_id <= 0) die('Invalid hotel selected.');

$hotel_q = mysqli_query($conn, "SELECT * FROM hotels WHERE id = $hotel_id");
if (!$hotel_q || mysqli_num_rows($hotel_q) == 0) die('Hotel not found.');
$hotel = mysqli_fetch_assoc($hotel_q);

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_name = mysqli_real_escape_string($conn, $_POST['user_name'] ?? ($_SESSION['email'] ?? 'Guest'));
    $email = mysqli_real_escape_string($conn, $_POST['email'] ?? ($_SESSION['email'] ?? ''));
    $phone = mysqli_real_escape_string($conn, $_POST['phone'] ?? ($_SESSION['phone'] ?? ''));
    $nights = isset($_POST['nights']) ? max(1,(int)$_POST['nights']) : 1;
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method'] ?? 'online');

    if ($hotel['available_rooms'] <= 0) {
        $message = '❌ No rooms available.';
    } else {
        $amount = (float)$hotel['price_per_night'] * $nights;
        $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : NULL;
        $insert = "INSERT INTO bookings (user_id, user_name, email, phone, service_type, service_id, amount, payment_method, status) VALUES (" .
                  ($user_id === NULL ? 'NULL' : $user_id) . ", '" . $user_name . "', '" . $email . "', '" . $phone . "', 'hotel', $hotel_id, $amount, '" . $payment_method . "', 'paid')";
        if (mysqli_query($conn,$insert)) {
            mysqli_query($conn, "UPDATE hotels SET available_rooms = available_rooms - 1 WHERE id = $hotel_id AND available_rooms > 0");
            $message = '✅ Hotel booked! Booking id: ' . mysqli_insert_id($conn);
        } else {
            $message = '❌ Booking failed: ' . mysqli_error($conn);
        }
    }
    $hotel_q = mysqli_query($conn, "SELECT * FROM hotels WHERE id = $hotel_id");
    $hotel = mysqli_fetch_assoc($hotel_q);
}

mysqli_close($conn);
?>

<!doctype html>
<html>
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Book Hotel</title>
<link rel="stylesheet" href="styles.css">
</head>
<body>
<div class="container">
    <h2>Book Hotel: <?php echo htmlspecialchars($hotel['name']); ?> — <?php echo htmlspecialchars($hotel['city']); ?></h2>
    <p><strong>Price/night:</strong> ₹<?php echo number_format($hotel['price_per_night']); ?> &nbsp; <strong>Rooms available:</strong> <?php echo htmlspecialchars($hotel['available_rooms']); ?></p>

    <?php if ($message): ?><div style="padding:10px;border-radius:8px;margin:12px 0;background:#f1f1f1"><?php echo $message; ?></div><?php endif; ?>

    <form method="POST">
        <div class="field"><div class="label">Full name</div><input type="text" name="user_name" required style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd" value="<?php echo isset($_SESSION['email'])?htmlspecialchars($_SESSION['email']):'';?>"></div>
        <div class="field"><div class="label">Email</div><input type="email" name="email" required style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd" value="<?php echo isset($_SESSION['email'])?htmlspecialchars($_SESSION['email']):'';?>"></div>
        <div class="field"><div class="label">Phone</div><input type="text" name="phone" required style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd" value="<?php echo isset($_SESSION['phone'])?htmlspecialchars($_SESSION['phone']):'';?>"></div>
        <div class="field"><div class="label">Nights</div><input type="number" name="nights" min="1" value="1" style="width:120px;padding:10px;border-radius:6px;border:1px solid #ddd"></div>
        <div class="field"><div class="label">Payment method</div><select name="payment_method" style="padding:10px;border-radius:6px;border:1px solid #ddd"><option value="card">Card</option><option value="upi">UPI</option><option value="cod">Cash</option></select></div>
        <button class="btn" type="submit">Confirm Booking</button>
    </form>
    <p style="margin-top:12px"><a href="hotels.php">← Back to Hotels</a></p>
</div>
</body>
</html>