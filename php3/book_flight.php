<?php
session_start();

// DB connection
$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'my_db';
$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) die('DB connection failed: '.mysqli_connect_error());

$flight_id = isset($_GET['flight_id']) ? (int)$_GET['flight_id'] : 0;
if ($flight_id <= 0) {
    die('Invalid flight selected.');
}

// Fetch flight
$flight_q = mysqli_query($conn, "SELECT * FROM flights WHERE id = $flight_id");
if (!$flight_q || mysqli_num_rows($flight_q) == 0) {
    die('Flight not found.');
}
$flight = mysqli_fetch_assoc($flight_q);

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_name = mysqli_real_escape_string($conn, $_POST['user_name'] ?? ($_SESSION['email'] ?? 'Guest'));
    $email = mysqli_real_escape_string($conn, $_POST['email'] ?? ($_SESSION['email'] ?? ''));
    $phone = mysqli_real_escape_string($conn, $_POST['phone'] ?? ($_SESSION['phone'] ?? ''));
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method'] ?? 'online');

    // Check availability
    if ($flight['available_seats'] <= 0) {
        $message = '❌ No seats available for this flight.';
    } else {
        $amount = (float)$flight['price'];
        $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : NULL;

        $insert = "INSERT INTO bookings (user_id, user_name, email, phone, service_type, service_id, amount, payment_method, status) VALUES (" .
                   ($user_id === NULL ? 'NULL' : $user_id) . ", '" . $user_name . "', '" . $email . "', '" . $phone . "', 'flight', $flight_id, $amount, '" . $payment_method . "', 'paid')";

        if (mysqli_query($conn, $insert)) {
            // decrement seat
            mysqli_query($conn, "UPDATE flights SET available_seats = available_seats - 1 WHERE id = $flight_id AND available_seats > 0");
            $message = '✅ Booking successful! Your booking id: ' . mysqli_insert_id($conn);
        } else {
            $message = '❌ Booking failed: ' . mysqli_error($conn);
        }
    }
    // Refresh flight data
    $flight_q = mysqli_query($conn, "SELECT * FROM flights WHERE id = $flight_id");
    $flight = mysqli_fetch_assoc($flight_q);
}

mysqli_close($conn);
?>

<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Book Flight</title>
<link rel="stylesheet" href="styles.css">
</head>
<body>
<div class="container">
    <h2>Book Flight: <?php echo htmlspecialchars($flight['airline']); ?> — <?php echo htmlspecialchars($flight['departure_city']); ?> → <?php echo htmlspecialchars($flight['arrival_city']); ?></h2>
    <p><strong>Date:</strong> <?php echo htmlspecialchars($flight['departure_date']); ?> &nbsp; <strong>Time:</strong> <?php echo htmlspecialchars($flight['departure_time']); ?></p>
    <p><strong>Price:</strong> ₹<?php echo number_format($flight['price']); ?> &nbsp; <strong>Seats available:</strong> <?php echo htmlspecialchars($flight['available_seats']); ?></p>

    <?php if ($message): ?>
        <div style="padding:10px;border-radius:8px;margin:12px 0;background:#f1f1f1"><?php echo $message; ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="field">
            <div class="label">Full name</div>
            <input type="text" name="user_name" required value="<?php echo isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : ''; ?>" style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd">
        </div>
        <div class="field">
            <div class="label">Email</div>
            <input type="email" name="email" required value="<?php echo isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : ''; ?>" style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd">
        </div>
        <div class="field">
            <div class="label">Phone</div>
            <input type="text" name="phone" required value="<?php echo isset($_SESSION['phone']) ? htmlspecialchars($_SESSION['phone']) : ''; ?>" style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd">
        </div>
        <div class="field">
            <div class="label">Payment method</div>
            <select name="payment_method" style="padding:10px;border-radius:6px;border:1px solid #ddd">
                <option value="card">Card</option>
                <option value="upi">UPI</option>
                <option value="cod">Cash on Arrival</option>
            </select>
        </div>
        <button class="btn" type="submit">Confirm Booking</button>
    </form>
    <p style="margin-top:12px"><a href="flights.php">← Back to Flights</a></p>
</div>
</body>
</html>