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

$step='details'; $message=''; $ticket=null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])){
    $action = $_POST['action'];
    if ($action === 'proceed_payment'){
        $user_name = trim($_POST['user_name'] ?? ($_SESSION['email'] ?? 'Guest'));
        $email = trim($_POST['email'] ?? ($_SESSION['email'] ?? ''));
        $phone = trim($_POST['phone'] ?? ($_SESSION['phone'] ?? ''));
        $distance = max(1,(int)($_POST['distance'] ?? 10));
        if ($user_name===''||$email===''||$phone===''){ $message='Please fill required details.'; $step='details'; }
        elseif ($ride['available'] <= 0){ $message='❌ No vehicles available.'; $step='details'; }
        else { $amount = (isset($ride['price_per_km']) ? round($ride['price_per_km']*$distance,2) : 100.00); $step='payment'; }
    } elseif ($action === 'confirm_payment'){
        $user_name = mysqli_real_escape_string($conn, $_POST['user_name'] ?? ($_SESSION['email'] ?? 'Guest'));
        $email = mysqli_real_escape_string($conn, $_POST['email'] ?? ($_SESSION['email'] ?? ''));
        $phone = mysqli_real_escape_string($conn, $_POST['phone'] ?? ($_SESSION['phone'] ?? ''));
        $distance = max(1,(int)($_POST['distance'] ?? 10));
        $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method'] ?? 'card');
        $amount = (float)($_POST['amount'] ?? (isset($ride['price_per_km']) ? round($ride['price_per_km']*$distance,2) : 100.00));

        if ($ride['available'] <= 0){ $message='❌ No vehicles available.'; $step='details'; }
        else {
            $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : NULL;
            $insert = "INSERT INTO bookings (user_id, user_name, email, phone, service_type, service_id, amount, payment_method, status) VALUES (".
                      ($user_id===NULL?'NULL':$user_id).", '".$user_name."', '".$email."', '".$phone."', 'ride', $ride_id, $amount, '".$payment_method."', 'paid')";
            if (mysqli_query($conn,$insert)){
                mysqli_query($conn, "UPDATE rapido SET available = available - 1 WHERE id = $ride_id AND available > 0");
                $booking_id = mysqli_insert_id($conn);
                $ticket = ['booking_id'=>$booking_id,'service'=>'ride','ride'=>$ride,'amount'=>$amount,'name'=>$user_name,'email'=>$email,'phone'=>$phone,'distance'=>$distance];
                $step='ticket';
            } else { $message='❌ Booking failed: '.mysqli_error($conn); $step='details'; }
        }
    }
}

// Refresh
$ride_q = mysqli_query($conn, "SELECT * FROM rapido WHERE id = $ride_id");
$ride = mysqli_fetch_assoc($ride_q);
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
    <p class="small">Price/km: ₹<?php echo isset($ride['price_per_km'])?number_format($ride['price_per_km'],2):'N/A'; ?> • Available: <?php echo htmlspecialchars($ride['available']); ?></p>

    <?php if ($message): ?><div style="padding:10px;border-radius:8px;margin:12px 0;background:#f8d7da;color:#721c24"><?php echo $message; ?></div><?php endif; ?>

    <?php if ($step === 'details'): ?>
        <form method="POST">
            <input type="hidden" name="action" value="proceed_payment">
            <div class="field"><div class="label">Full name</div><input type="text" name="user_name" required style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd" value="<?php echo isset($_SESSION['email'])?htmlspecialchars($_SESSION['email']):'';?>"></div>
            <div class="field"><div class="label">Email</div><input type="email" name="email" required style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd"></div>
            <div class="field"><div class="label">Phone</div><input type="text" name="phone" required style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd"></div>
            <div class="field"><div class="label">Distance (km)</div><input type="number" name="distance" min="1" value="10" style="width:120px;padding:10px;border-radius:6px;border:1px solid #ddd"></div>
            <div style="margin:12px 0"><strong>Approx price/km:</strong> ₹<?php echo isset($ride['price_per_km'])?number_format($ride['price_per_km'],2):'N/A'; ?></div>
            <button class="btn" type="submit">Proceed to Payment</button>
        </form>
        <p style="margin-top:12px"><a href="rapido.php">← Back to Rides</a></p>

    <?php elseif ($step === 'payment'): ?>
        <h3>Payment</h3>
        <p class="small">Amount to pay: <strong>₹<?php echo number_format($amount,2); ?></strong></p>
        <form method="POST">
            <input type="hidden" name="action" value="confirm_payment">
            <input type="hidden" name="amount" value="<?php echo htmlspecialchars($amount); ?>">
            <input type="hidden" name="distance" value="<?php echo htmlspecialchars($distance); ?>">
            <input type="hidden" name="user_name" value="<?php echo htmlspecialchars($user_name); ?>">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
            <input type="hidden" name="phone" value="<?php echo htmlspecialchars($phone); ?>">
            <div class="field"><div class="label">Payment Method</div><select name="payment_method" style="padding:10px;border-radius:6px;border:1px solid #ddd"><option value="card">Card</option><option value="upi">UPI</option><option value="cash">Cash</option></select></div>
            <button class="btn" type="submit">Confirm Payment</button>
        </form>
        <p style="margin-top:12px"><a href="book_ride_v2.php?ride_id=<?php echo $ride_id; ?>">← Edit details</a></p>

    <?php elseif ($step === 'ticket' && $ticket !== null): ?>
        <h3>🎫 Booking Confirmed</h3>
        <div class="ticket">
            <p><strong>Booking ID:</strong> <?php echo htmlspecialchars($ticket['booking_id']); ?></p>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($ticket['name']); ?></p>
            <p><strong>Ride:</strong> <?php echo htmlspecialchars($ticket['ride']['provider']); ?> — <?php echo htmlspecialchars($ticket['ride']['city']); ?></p>
            <p><strong>Distance:</strong> <?php echo htmlspecialchars($ticket['distance']); ?> km</p>
            <p><strong>Amount Paid:</strong> ₹<?php echo number_format($ticket['amount'],2); ?></p>
        </div>
        <p style="margin-top:12px">You will be redirected to the homepage shortly.</p>
        <p><a href="index.html">Go to Home now</a></p>
        <script>setTimeout(function(){ window.location.href = 'index.html'; }, 6000);</script>
    <?php endif; ?>

</div>
</body>
</html>