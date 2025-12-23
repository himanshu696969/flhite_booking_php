<?php
session_start();
$confirm = isset($_SESSION['booking_confirm']) ? $_SESSION['booking_confirm'] : null;
if (!$confirm) {
    header('Location: index.html');
    exit;
}

// copy values and then clear to avoid re-show
$bookingId = isset($confirm['id']) ? $confirm['id'] : null;
$first = isset($confirm['first_name']) ? htmlspecialchars($confirm['first_name']) : '';
$last = isset($confirm['last_name']) ? htmlspecialchars($confirm['last_name']) : '';
$method = isset($confirm['payment_method']) ? htmlspecialchars($confirm['payment_method']) : '';
$ref = isset($confirm['payment_ref']) ? htmlspecialchars($confirm['payment_ref']) : '';
$brand = isset($confirm['brand']) ? htmlspecialchars($confirm['brand']) : '';
$created = isset($confirm['created_at']) ? htmlspecialchars($confirm['created_at']) : date('Y-m-d H:i:s');

// remove session confirmation to prevent re-show on refresh
unset($_SESSION['booking_confirm']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Booking Confirmed</title>
  <link rel="stylesheet" href="styles.css">
  <style>
    .confirm-box{max-width:720px;margin:3rem auto;padding:2rem;background:#fff;border-radius:10px;box-shadow:0 6px 18px rgba(0,0,0,.06)}
    .confirm-row{display:flex;justify-content:space-between;gap:1rem;padding:.5rem 0}
    .confirm-title{font-size:1.5rem;margin-bottom:1rem}
  </style>
</head>
<body>
  <header class="header">
    <nav class="navbar">
      <div class="nav-brand"><h1>✈️ Sky Wings</h1></div>
      <div class="nav-links">
        <a href="index.html" class="nav-link">Home</a>
      </div>
    </nav>
  </header>

  <main class="main-content">
    <div class="confirm-box">
      <div class="confirm-title">Booking Confirmed</div>
      <div class="confirm-row"><strong>Booking ID</strong><span><?php echo $bookingId ? $bookingId : 'N/A'; ?></span></div>
      <div class="confirm-row"><strong>Name</strong><span><?php echo trim($first . ' ' . $last); ?></span></div>
      <div class="confirm-row"><strong>Payment Method</strong><span><?php echo $method ? $method : 'N/A'; ?> <?php echo $brand ? '(' . $brand . ')' : ''; ?></span></div>
      <div class="confirm-row"><strong>Reference</strong><span><?php echo $ref ? $ref : 'N/A'; ?></span></div>
      <div class="confirm-row"><strong>Created</strong><span><?php echo $created; ?></span></div>

      <div style="margin-top:1.25rem;display:flex;gap:.5rem">
        <a href="index.html" class="btn" style="background:#007bff;color:#fff;padding:.6rem 1rem;border-radius:8px;text-decoration:none">Back to Home</a>
        <a href="my_bookings.php" class="btn" style="background:#28a745;color:#fff;padding:.6rem 1rem;border-radius:8px;text-decoration:none">View My Bookings</a>
      </div>
    </div>
  </main>
</body>
</html>
