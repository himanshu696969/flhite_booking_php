<?php
session_start();
// DB connection
$host = 'localhost'; $user = 'root'; $pass = ''; $db = 'my_db';
$conn = mysqli_connect($host,$user,$pass,$db);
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

$step = 'details'; // details | payment | ticket
$message = '';
$ticket = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'proceed_payment') {
        $user_name = trim($_POST['user_name'] ?? ($_SESSION['email'] ?? 'Guest'));
        $email = trim($_POST['email'] ?? ($_SESSION['email'] ?? ''));
        $phone = trim($_POST['phone'] ?? ($_SESSION['phone'] ?? ''));

        // basic validation
        if ($user_name === '' || $email === '' || $phone === '') {
            $message = 'Please fill all required details.';
            $step = 'details';
        } elseif ($flight['available_seats'] <= 0) {
            $message = '❌ No seats available.';
            $step = 'details';
        } else {
            $amount = (float)$flight['price'];
            $step = 'payment';
        }
    } elseif ($action === 'confirm_payment') {
        $user_name = mysqli_real_escape_string($conn, $_POST['user_name'] ?? ($_SESSION['email'] ?? 'Guest'));
        $email = mysqli_real_escape_string($conn, $_POST['email'] ?? ($_SESSION['email'] ?? ''));
        $phone = mysqli_real_escape_string($conn, $_POST['phone'] ?? ($_SESSION['phone'] ?? ''));
        $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method'] ?? 'card');
        $amount = (float)($_POST['amount'] ?? $flight['price']);

        // If paying by card, validate required card fields (we do NOT store full card/CVV)
        if ($payment_method === 'card') {
            $raw_card = $_POST['card_number'] ?? '';
            $card_number = preg_replace('/\D+/', '', $raw_card);
            $card_name = trim($_POST['card_name'] ?? '');
            $cvv = trim($_POST['cvv'] ?? '');

            // basic validation: length checks
            if (strlen($card_number) < 12 || strlen($card_number) > 19) {
                $message = 'Please enter a valid card number (12-19 digits).';
                $step = 'payment';
            } elseif ($card_name === '') {
                $message = 'Please enter the name on the card.';
                $step = 'payment';
            } elseif (!preg_match('/^[0-9]{3,4}$/', $cvv)) {
                $message = 'Please enter a valid CVV (3 or 4 digits).';
                $step = 'payment';
            }
        }

        if ($flight['available_seats'] <= 0) {
            $message = '❌ No seats available.';
            $step = 'details';
        } else {
            $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : NULL;
            $insert = "INSERT INTO bookings (user_id, user_name, email, phone, service_type, service_id, amount, payment_method, status) VALUES (" .
                       ($user_id === NULL ? 'NULL' : $user_id) . ", '" . $user_name . "', '" . $email . "', '" . $phone . "', 'flight', $flight_id, $amount, '" . $payment_method . "', 'paid')";
            if (mysqli_query($conn, $insert)) {
                mysqli_query($conn, "UPDATE flights SET available_seats = available_seats - 1 WHERE id = $flight_id AND available_seats > 0");
                $booking_id = mysqli_insert_id($conn);
                $ticket = [
                    'booking_id' => $booking_id,
                    'service' => 'flight',
                    'flight' => $flight,
                    'amount' => $amount,
                    'name' => $user_name,
                    'email' => $email,
                    'phone' => $phone,
                    'payment_method' => $payment_method,
                    // for display only: mask card if provided
                    'payment_display' => ($payment_method === 'card' && isset($card_number) ? 'Card ending ' . substr($card_number, -4) : ucfirst($payment_method)),
                ];
                $step = 'ticket';
            } else {
                $message = '❌ Booking failed: ' . mysqli_error($conn);
                $step = 'details';
            }
        }
    }
    elseif ($action === 'submit_review') {
        // Safe review handling: detect available columns in `reviews` and insert only supported fields.
        $booking_for = (int)($_POST['booking_id'] ?? 0);
        $rating = max(1, min(5, (int)($_POST['rating'] ?? 0)));
        $comment = trim($_POST['comment'] ?? '');

        // If reviews table exists, attempt a best-effort insert using available columns.
        $check = mysqli_query($conn, "SHOW TABLES LIKE 'reviews'");
        if ($check && mysqli_num_rows($check) > 0) {
            $colsRes = mysqli_query($conn, "SHOW COLUMNS FROM reviews");
            $cols = [];
            while ($c = mysqli_fetch_assoc($colsRes)) { $cols[] = $c['Field']; }

            $fields = [];
            $values = [];

            // prefer numeric uid stored as 'uid', fallback to numeric user_id session if present
            $uid = null;
            if (isset($_SESSION['uid']) && $_SESSION['uid']) { $uid = (int)$_SESSION['uid']; }
            elseif (isset($_SESSION['user_id']) && is_numeric($_SESSION['user_id'])) { $uid = (int)$_SESSION['user_id']; }

            if (in_array('user_id', $cols)) {
                $fields[] = 'user_id';
                $values[] = ($uid !== null) ? (int)$uid : 'NULL';
            }
            if (in_array('booking_id', $cols)) {
                $fields[] = 'booking_id';
                $values[] = (int)$booking_for;
            }
            // service field variations
            if (in_array('service', $cols)) {
                $fields[] = 'service';
                $values[] = "'" . mysqli_real_escape_string($conn, 'flight') . "'";
            } elseif (in_array('service_type', $cols)) {
                $fields[] = 'service_type';
                $values[] = "'" . mysqli_real_escape_string($conn, 'flight') . "'";
            }
            if (in_array('service_id', $cols)) {
                $fields[] = 'service_id';
                $values[] = (int)$flight_id;
            }
            if (in_array('rating', $cols)) {
                $fields[] = 'rating';
                $values[] = (int)$rating;
            }
            if (in_array('comment', $cols)) {
                $fields[] = 'comment';
                $values[] = "'" . mysqli_real_escape_string($conn, $comment) . "'";
            }
            // created / created_at
            if (in_array('created_at', $cols)) {
                $fields[] = 'created_at';
                $values[] = "'" . date('Y-m-d H:i:s') . "'";
            } elseif (in_array('created', $cols)) {
                $fields[] = 'created';
                $values[] = "'" . date('Y-m-d H:i:s') . "'";
            }

            if (count($fields) > 0) {
                $ins_sql = "INSERT INTO reviews (" . implode(',', $fields) . ") VALUES (" . implode(',', $values) . ")";
                @mysqli_query($conn, $ins_sql);
            }
        }

        // Redirect to home to avoid showing internal DB errors to users
        mysqli_close($conn);
        header('Location: index.html');
        exit();
    }
}

// Refresh flight data
$flight_q = mysqli_query($conn, "SELECT * FROM flights WHERE id = $flight_id");
$flight = mysqli_fetch_assoc($flight_q);

mysqli_close($conn);
?>

<!doctype html>
<html>
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Book Flight</title>
<link rel="stylesheet" href="styles.css">
</head>
<body>
<div class="container">
    <h2>Book Flight: <?php echo htmlspecialchars($flight['airline']); ?> — <?php echo htmlspecialchars($flight['departure_city']); ?> → <?php echo htmlspecialchars($flight['arrival_city']); ?></h2>
    <p class="small">Date: <?php echo htmlspecialchars($flight['departure_date']); ?> • Time: <?php echo htmlspecialchars($flight['departure_time']); ?></p>

    <?php if ($message): ?><div style="padding:10px;border-radius:8px;margin:12px 0;background:#f8d7da;color:#721c24"><?php echo $message; ?></div><?php endif; ?>

    <?php if ($step === 'details'): ?>
        <form method="POST">
            <input type="hidden" name="action" value="proceed_payment">
            <div class="field"><div class="label">Full name</div><input type="text" name="user_name" required style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd" value="<?php echo isset($_SESSION['email'])?htmlspecialchars($_SESSION['email']):'';?>"></div>
            <div class="field"><div class="label">Email</div><input type="email" name="email" required style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd" value="<?php echo isset($_SESSION['email'])?htmlspecialchars($_SESSION['email']):'';?>"></div>
            <div class="field"><div class="label">Phone</div><input type="text" name="phone" required style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd" value="<?php echo isset($_SESSION['phone'])?htmlspecialchars($_SESSION['phone']):'';?>"></div>
            <div style="margin:12px 0"><strong>Price:</strong> ₹<?php echo number_format($flight['price']); ?></div>
            <button class="btn" type="submit">Proceed to Payment</button>
        </form>
        <p style="margin-top:12px"><a href="flights.php">← Back to Flights</a></p>

    <?php elseif ($step === 'payment'): ?>
        <h3>Payment</h3>
        <p class="small">Amount to pay: <strong>₹<?php echo number_format($amount); ?></strong></p>
        <form method="POST">
            <input type="hidden" name="action" value="confirm_payment">
            <input type="hidden" name="amount" value="<?php echo htmlspecialchars($amount); ?>">
            <input type="hidden" name="user_name" value="<?php echo htmlspecialchars($user_name); ?>">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
            <input type="hidden" name="phone" value="<?php echo htmlspecialchars($phone); ?>">

            <div class="field"><div class="label">Payment Method</div>
                <select name="payment_method" id="payment_method" style="padding:10px;border-radius:6px;border:1px solid #ddd">
                    <option value="card">Card</option>
                    <option value="upi">UPI</option>
                    <option value="netbanking">Net Banking</option>
                </select>
            </div>

            <div id="card_fields" style="display:block;margin-bottom:12px">
                <div class="field"><div class="label">Card Number</div>
                    <input type="text" name="card_number" id="card_number" placeholder="1234 5678 9012 3456" style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd"></div>
                <div class="field"><div class="label">Name on Card</div>
                    <input type="text" name="card_name" id="card_name" placeholder="Full name as on card" style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd"></div>
                <div class="field" style="display:flex;gap:10px">
                    <div style="flex:1">
                        <div class="label">Expiry (MM/YY)</div>
                        <input type="text" name="expiry" id="expiry" placeholder="MM/YY" style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd">
                    </div>
                    <div style="width:140px">
                        <div class="label">CVV</div>
                        <input type="text" name="cvv" id="cvv" placeholder="123" style="width:100%;padding:10px;border-radius:6px;border:1px solid #ddd">
                    </div>
                </div>
            </div>

            <button class="btn" type="submit">Confirm Payment</button>
        </form>
        <p style="margin-top:12px"><a href="book_flight_v2.php?flight_id=<?php echo $flight_id; ?>">← Edit details</a></p>

        <script>
            (function(){
                var pm = document.getElementById('payment_method');
                var cardFields = document.getElementById('card_fields');
                function update(){
                    if (!pm) return;
                    if (pm.value === 'card') { cardFields.style.display = 'block'; }
                    else { cardFields.style.display = 'none'; }
                }
                pm && pm.addEventListener('change', update);
                update();
                var cnum = document.getElementById('card_number');
                if (cnum) cnum.addEventListener('input', function(e){
                    var v = this.value.replace(/\D/g,'').slice(0,19);
                    var groups = v.match(/.{1,4}/g);
                    this.value = groups ? groups.join(' ') : v;
                });
            })();
        </script>

    <?php elseif ($step === 'ticket' && $ticket !== null): ?>
        <h3>🎫 Booking Confirmed</h3>
        <div class="ticket">
            <p><strong>Booking ID:</strong> <?php echo htmlspecialchars($ticket['booking_id']); ?></p>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($ticket['name']); ?></p>
            <p><strong>Flight:</strong> <?php echo htmlspecialchars($ticket['flight']['airline']); ?> — <?php echo htmlspecialchars($ticket['flight']['departure_city']); ?> → <?php echo htmlspecialchars($ticket['flight']['arrival_city']); ?></p>
            <p><strong>Date / Time:</strong> <?php echo htmlspecialchars($ticket['flight']['departure_date']); ?> • <?php echo htmlspecialchars($ticket['flight']['departure_time']); ?></p>
            <p><strong>Amount Paid:</strong> ₹<?php echo number_format($ticket['amount'],2); ?></p>
            <?php if (!empty($ticket['payment_display'])): ?>
                <p><strong>Payment:</strong> <?php echo htmlspecialchars($ticket['payment_display']); ?></p>
            <?php endif; ?>
        </div>
        <div style="margin-top:12px">
            <p>Thanks for booking with SkyWings! We'd love to hear about your experience.</p>

            <form method="POST" style="margin-top:10px;">
                <input type="hidden" name="action" value="submit_review">
                <input type="hidden" name="booking_id" value="<?php echo htmlspecialchars($ticket['booking_id']); ?>">
                <div style="margin-bottom:8px"><label class="label">Rating</label>
                    <select name="rating" style="padding:8px;border-radius:6px;border:1px solid #ddd">
                        <option value="5">5 - Excellent</option>
                        <option value="4">4 - Very good</option>
                        <option value="3">3 - Good</option>
                        <option value="2">2 - Fair</option>
                        <option value="1">1 - Poor</option>
                    </select>
                </div>
                <div style="margin-bottom:8px"><label class="label">Comments (optional)</label>
                    <textarea name="comment" rows="3" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ddd" placeholder="Share your feedback..."></textarea>
                </div>
                <button class="btn" type="submit">Submit Review</button>
            </form>

            <p style="margin-top:12px"><a href="index.html">Go to Home now</a></p>
            <script>setTimeout(function(){ window.location.href = 'index.html'; }, 8000);</script>
        </div>
    <?php endif; ?>

</div>
</body>
</html>