<?php
session_start();
$host='localhost';$user='root';$pass='';$db='my_db';
$conn=mysqli_connect($host,$user,$pass,$db);
if(!$conn) die('DB connection failed: '.mysqli_connect_error());

$hotel_id = isset($_GET['hotel_id']) ? (int)$_GET['hotel_id'] : 0;
if ($hotel_id <= 0) die('Invalid hotel selected.');

$hotel_q = mysqli_query($conn, "SELECT * FROM hotels WHERE id = $hotel_id");
if (!$hotel_q || mysqli_num_rows($hotel_q) == 0) die('Hotel not found.');
$hotel = mysqli_fetch_assoc($hotel_q);

$step = 'details'; $message=''; $ticket=null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])){
    $action = $_POST['action'];
    if ($action === 'proceed_payment'){
        $user_name = trim($_POST['user_name'] ?? ($_SESSION['email'] ?? 'Guest'));
        $email = trim($_POST['email'] ?? ($_SESSION['email'] ?? ''));
        $phone = trim($_POST['phone'] ?? ($_SESSION['phone'] ?? ''));
        $nights = max(1,(int)($_POST['nights'] ?? 1));
        if ($user_name === '' || $email === '' || $phone === ''){
            $message = 'Please fill all required details.'; $step='details';
        } elseif ($hotel['available_rooms'] <= 0){
            $message = '❌ No rooms available.'; $step='details';
        } else {
            $amount = (float)$hotel['price_per_night'] * $nights;
            $step='payment';
        }
    } elseif ($action === 'confirm_payment'){
        $user_name = mysqli_real_escape_string($conn, $_POST['user_name'] ?? ($_SESSION['email'] ?? 'Guest'));
        $email = mysqli_real_escape_string($conn, $_POST['email'] ?? ($_SESSION['email'] ?? ''));
        $phone = mysqli_real_escape_string($conn, $_POST['phone'] ?? ($_SESSION['phone'] ?? ''));
        $nights = max(1,(int)($_POST['nights'] ?? 1));
        $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method'] ?? 'card');
        $amount = (float)($_POST['amount'] ?? ($hotel['price_per_night'] * $nights));

        if ($hotel['available_rooms'] <= 0){ $message='❌ No rooms available.'; $step='details'; }
        else {
            $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : NULL;
            $insert = "INSERT INTO bookings (user_id, user_name, email, phone, service_type, service_id, amount, payment_method, status) VALUES (".
                      ($user_id===NULL?'NULL':$user_id).", '".$user_name."', '".$email."', '".$phone."', 'hotel', $hotel_id, $amount, '".$payment_method."', 'paid')";
            if (mysqli_query($conn,$insert)){
                mysqli_query($conn, "UPDATE hotels SET available_rooms = available_rooms - 1 WHERE id = $hotel_id AND available_rooms > 0");
                $booking_id = mysqli_insert_id($conn);
                $ticket = ['booking_id'=>$booking_id,'service'=>'hotel','hotel'=>$hotel,'amount'=>$amount,'name'=>$user_name,'email'=>$email,'phone'=>$phone,'nights'=>$nights];
                $step='ticket';
            } else { $message = '❌ Booking failed: '.mysqli_error($conn); $step='details'; }
        }
    }
}

// Refresh
$hotel_q = mysqli_query($conn, "SELECT * FROM hotels WHERE id = $hotel_id");
$hotel = mysqli_fetch_assoc($hotel_q);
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
    <p class="small">Price/night: ₹<?php echo number_format($hotel['price_per_night']); ?> • Rooms available: <?php echo htmlspecialchars($hotel['available_rooms']); ?></p>

    <?php if ($message): ?><div style="padding:10px;border-radius:8px;margin:12px 0;background:#f8d7da;color:#721c24"><?php echo $message; ?></div><?php endif; ?>

    <?php if ($step === 'details'): ?>
        <form method="POST">
            <input type="hidden" name="action" value="proceed_payment">
            <div class="field"><div class="label">Full name</div><input type="text" name="user_name" required style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd" value="<?php echo isset($_SESSION['email'])?htmlspecialchars($_SESSION['email']):'';?>"></div>
            <div class="field"><div class="label">Email</div><input type="email" name="email" required style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd"></div>
            <div class="field"><div class="label">Phone</div><input type="text" name="phone" required style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd"></div>
            <div class="field"><div class="label">Nights</div><input type="number" name="nights" min="1" value="1" style="width:120px;padding:10px;border-radius:6px;border:1px solid #ddd"></div>
            <div style="margin:12px 0"><strong>Price per night:</strong> ₹<?php echo number_format($hotel['price_per_night']); ?></div>
            <button class="btn" type="submit">Proceed to Payment</button>
        </form>
        <p style="margin-top:12px"><a href="hotels.php">← Back to Hotels</a></p>

    <?php elseif ($step === 'payment'): ?>
        <h3>Payment</h3>
        <p class="small">Amount to pay: <strong>₹<?php echo number_format($amount,2); ?></strong></p>
        <form method="POST">
            <input type="hidden" name="action" value="confirm_payment">
            <input type="hidden" name="amount" value="<?php echo htmlspecialchars($amount); ?>">
            <input type="hidden" name="nights" value="<?php echo htmlspecialchars($nights); ?>">
            <input type="hidden" name="user_name" value="<?php echo htmlspecialchars($user_name); ?>">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
            <input type="hidden" name="phone" value="<?php echo htmlspecialchars($phone); ?>">
            <div class="field"><div class="label">Payment Method</div><select name="payment_method" style="padding:10px;border-radius:6px;border:1px solid #ddd"><option value="card">Card</option><option value="upi">UPI</option><option value="cod">Cash</option></select></div>
            <button class="btn" type="submit">Confirm Payment</button>
        </form>
        <p style="margin-top:12px"><a href="book_hotel_v2.php?hotel_id=<?php echo $hotel_id; ?>">← Edit details</a></p>

    <?php elseif ($step === 'ticket' && $ticket !== null): ?>
        <h3>🎫 Booking Confirmed</h3>
        <div class="ticket">
            <p><strong>Booking ID:</strong> <?php echo htmlspecialchars($ticket['booking_id']); ?></p>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($ticket['name']); ?></p>
            <p><strong>Hotel:</strong> <?php echo htmlspecialchars($ticket['hotel']['name']); ?> — <?php echo htmlspecialchars($ticket['hotel']['city']); ?></p>
            <p><strong>Nights:</strong> <?php echo htmlspecialchars($ticket['nights']); ?></p>
            <p><strong>Amount Paid:</strong> ₹<?php echo number_format($ticket['amount'],2); ?></p>
        </div>
        <p style="margin-top:12px">You will be redirected to the homepage shortly.</p>
        <p><a href="index.html">Go to Home now</a></p>
        <script>setTimeout(function(){ window.location.href = 'index.html'; }, 6000);</script>
    <?php endif; ?>

</div>
</body>
</html>