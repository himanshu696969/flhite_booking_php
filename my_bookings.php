<?php
session_start();

$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'my_db';
$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}

// Fetch all bookings from DB (or filter by logged-in user's email)
$sql = "SELECT * FROM bookings ORDER BY created_at DESC";
if (isset($_SESSION['email'])) {
    $email = mysqli_real_escape_string($conn, $_SESSION['email']);
    $sql = "SELECT * FROM bookings WHERE email = '$email' ORDER BY created_at DESC";
}

$res = mysqli_query($conn, $sql);
$bookings = [];
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $bookings[] = $row;
    }
}

// Filter bookings by type
$filter_type = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$filtered_bookings = $bookings;

if ($filter_type !== 'all') {
    $filtered_bookings = array_filter($bookings, function($booking) use ($filter_type) {
        return strtolower($booking['service_type']) === strtolower($filter_type);
    });
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - SkyWings</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
     
  background: linear-gradient(135deg, #efb76a, #df7e4e, #d8923bc8, #ef7d3b);
     .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { background: white; padding: 20px 30px; border-radius: 10px; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center; }
        .header h1 { color: #667eea; font-size: 1.8em; }
        .back-btn { background: #667eea; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; text-decoration: none; font-size: 14px; transition: all 0.3s; }
        .back-btn:hover { background: #5568d3; transform: translateY(-2px); }
        .filters { background: white; padding: 20px 30px; border-radius: 10px; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); display: flex; gap: 15px; flex-wrap: wrap; }
        .filter-btn { padding: 10px 20px; border: 2px solid #ddd; background: white; border-radius: 25px; cursor: pointer; font-weight: 600; transition: all 0.3s; text-decoration: none; color: #666; }
        .filter-btn:hover, .filter-btn.active { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-color: #667eea; }
        .bookings-container { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .booking-card { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); transition: all 0.3s; border-left: 5px solid #667eea; }
        .booking-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
        .booking-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 2px solid #eee; }
        .booking-type { font-weight: 700; font-size: 18px; color: #667eea; }
        .status-badge { display: inline-block; padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; }
        .status-paid { background: #d4edda; color: #155724; }
        .status-pending { background: #fff3cd; color: #856404; }
        .booking-details { margin: 15px 0; font-size: 14px; line-height: 1.8; color: #666; }
        .detail-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f0f0f0; }
        .detail-row strong { color: #333; }
        .booking-price { background: #f8f9fa; padding: 12px; border-radius: 8px; margin: 15px 0; display: flex; justify-content: space-between; align-items: center; font-weight: 700; }
        .price-label { color: #666; }
        .price-amount { color: #667eea; font-size: 20px; }
        .booking-actions { display: flex; gap: 10px; margin-top: 15px; }
        .action-btn { flex: 1; padding: 10px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 13px; transition: all 0.3s; }
        .btn-details { background: #667eea; color: white; }
        .btn-details:hover { background: #5568d3; }
        .empty-message { background: white; padding: 60px 20px; border-radius: 10px; text-align: center; color: #999; grid-column: 1 / -1; }
        .empty-message i { font-size: 64px; margin-bottom: 20px; opacity: 0.3; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📋 My Bookings</h1>
            <a href="index.html" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Home</a>
        </div>

        <!-- Filters -->
        <div class="filters">
            <a href="my_bookings.php?filter=all" class="filter-btn <?php echo $filter_type === 'all' ? 'active' : ''; ?>">
                <i class="fas fa-th-list"></i> All Bookings
            </a>
            <a href="my_bookings.php?filter=flight" class="filter-btn <?php echo $filter_type === 'flight' ? 'active' : ''; ?>">
                <i class="fas fa-plane"></i> Flights
            </a>
            <a href="my_bookings.php?filter=hotel" class="filter-btn <?php echo $filter_type === 'hotel' ? 'active' : ''; ?>">
                <i class="fas fa-hotel"></i> Hotels
            </a>
            <a href="my_bookings.php?filter=ride" class="filter-btn <?php echo $filter_type === 'ride' ? 'active' : ''; ?>">
                <i class="fas fa-car"></i> Rides
            </a>
        </div>

        <!-- Bookings Display -->
        <div class="bookings-container">
            <?php if (count($filtered_bookings) > 0): ?>
                <?php foreach ($filtered_bookings as $booking): 
                    $service_type = strtolower($booking['service_type']);
                    $icon = $service_type === 'flight' ? '✈️' : ($service_type === 'hotel' ? '🏨' : '🚗');
                    $status_class = 'status-' . strtolower($booking['status']);
                ?>
                    <div class="booking-card">
                        <div class="booking-header">
                            <div class="booking-type"><?php echo $icon; ?> <?php echo ucfirst($service_type); ?></div>
                            <span class="status-badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($booking['status']); ?></span>
                        </div>

                        <div class="booking-details">
                            <div class="detail-row">
                                <strong>Booking ID:</strong>
                                <span style="color: #667eea; font-weight: 700;"><?php echo htmlspecialchars($booking['id']); ?></span>
                            </div>
                            <div class="detail-row">
                                <strong>Name:</strong>
                                <span><?php echo htmlspecialchars($booking['user_name']); ?></span>
                            </div>
                            <div class="detail-row">
                                <strong>Email:</strong>
                                <span><?php echo htmlspecialchars($booking['email']); ?></span>
                            </div>
                            <div class="detail-row">
                                <strong>Phone:</strong>
                                <span><?php echo htmlspecialchars($booking['phone']); ?></span>
                            </div>
                            <div class="detail-row">
                                <strong>Service ID:</strong>
                                <span><?php echo htmlspecialchars($booking['service_id']); ?></span>
                            </div>
                            <div class="detail-row">
                                <strong>Payment Method:</strong>
                                <span><?php echo htmlspecialchars($booking['payment_method']); ?></span>
                            </div>
                            <div class="detail-row">
                                <strong>Booked on:</strong>
                                <span><?php echo htmlspecialchars($booking['created_at']); ?></span>
                            </div>
                        </div>

                        <div class="booking-price">
                            <span class="price-label">Amount Paid:</span>
                            <span class="price-amount">₹<?php echo number_format($booking['amount'], 2); ?></span>
                        </div>

                        <div class="booking-actions">
                            <button class="action-btn btn-details" onclick="alert('Booking Confirmed!\n\nBooking ID: <?php echo htmlspecialchars($booking['id']); ?>\nAmount: ₹<?php echo number_format($booking['amount'], 2); ?>\nStatus: <?php echo htmlspecialchars($booking['status']); ?>')">📄 View</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-message">
                    <i class="fas fa-calendar-times"></i>
                    <p>No bookings found. Start booking your travel!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>