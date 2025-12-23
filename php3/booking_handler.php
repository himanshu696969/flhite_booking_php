<?php
session_start();
require_once 'db.php';

// Helper: detect card brand by prefix
function detect_card_brand($num) {
    $n = preg_replace('/\D/', '', $num);
    if (preg_match('/^4/', $n)) return 'Visa';
    if (preg_match('/^(5[1-5])/', $n)) return 'MasterCard';
    if (preg_match('/^3[47]/', $n)) return 'Amex';
    if (preg_match('/^6(?:011|5)/', $n)) return 'Discover';
    if (preg_match('/^35/', $n)) return 'JCB';
    return 'Unknown';
}

function mask_upi($upi) {
    $upi = trim($upi);
    if (strpos($upi, '@') === false) {
        // fallback: mask middle
        $len = strlen($upi);
        if ($len <= 4) return str_repeat('*', $len);
        return substr($upi,0,1) . str_repeat('*', max(1,$len-2)) . substr($upi,-1);
    }
    list($user,$domain) = explode('@', $upi, 2);
    $u_len = strlen($user);
    if ($u_len <= 2) {
        $maskedUser = $user[0] . '*';
    } elseif ($u_len <= 4) {
        $maskedUser = substr($user,0,1) . str_repeat('*', $u_len-1);
    } else {
        $maskedUser = substr($user,0,2) . str_repeat('*', max(1,$u_len-3)) . substr($user,-1);
    }
    return $maskedUser . '@' . $domain;
}

// Ensure POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html');
    exit;
}

$first = isset($_POST['firstName']) ? trim($_POST['firstName']) : '';
$last = isset($_POST['lastName']) ? trim($_POST['lastName']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
$paymentMethod = isset($_POST['paymentMethod']) ? trim($_POST['paymentMethod']) : 'unknown';
$payment_ref = '';
$brand = '';

if ($paymentMethod === 'card') {
    $cardNum = isset($_POST['cardNumber']) ? preg_replace('/\D/', '', $_POST['cardNumber']) : '';
    if ($cardNum !== '') {
        $last4 = substr($cardNum, -4);
        $brand = detect_card_brand($cardNum);
        $payment_ref = "Card ****" . $last4 . ($brand ? " ({$brand})" : '');
    } else {
        $payment_ref = 'Card (no-pan)';
    }
} elseif ($paymentMethod === 'upi') {
    $upiId = isset($_POST['upiId']) ? trim($_POST['upiId']) : '';
    $masked = $upiId ? mask_upi($upiId) : 'UPI (none)';
    $payment_ref = "UPI " . $masked;
} else {
    $payment_ref = 'Other';
}

// Create bookings table if missing (safe minimal schema)
$create_sql = "CREATE TABLE IF NOT EXISTS `bookings` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `first_name` VARCHAR(100),
    `last_name` VARCHAR(100),
    `email` VARCHAR(150),
    `phone` VARCHAR(50),
    `payment_method` VARCHAR(50),
    `payment_ref` VARCHAR(255),
    `brand` VARCHAR(50),
    `amount` DECIMAL(10,2) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
mysqli_query($conn, $create_sql);

// Insert safe record
$stmt = mysqli_prepare($conn, "INSERT INTO bookings (first_name,last_name,email,phone,payment_method,payment_ref,brand) VALUES (?,?,?,?,?,?,?)");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'sssssss', $first, $last, $email, $phone, $paymentMethod, $payment_ref, $brand);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// Store confirmation details in session and redirect to a PHP success page
$booking_id = mysqli_insert_id($conn);
$_SESSION['booking_confirm'] = array(
    'id' => $booking_id ? (int)$booking_id : null,
    'first_name' => $first,
    'last_name' => $last,
    'email' => $email,
    'phone' => $phone,
    'payment_method' => $paymentMethod,
    'payment_ref' => $payment_ref,
    'brand' => $brand,
    'created_at' => date('Y-m-d H:i:s')
);

header('Location: booking_success.php');
exit;

?>
