<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// Database connection
$host = "localhost";
$user = "root";
$pass = "";
$db = "my_db";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

$message = "";
$messageType = "";

// Add new flight
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'add') {
    $airline = mysqli_real_escape_string($conn, $_POST['airline']);
    $departure_city = mysqli_real_escape_string($conn, $_POST['departure_city']);
    $arrival_city = mysqli_real_escape_string($conn, $_POST['arrival_city']);
    $departure_date = mysqli_real_escape_string($conn, $_POST['departure_date']);
    $departure_time = mysqli_real_escape_string($conn, $_POST['departure_time']);
    $arrival_time = mysqli_real_escape_string($conn, $_POST['arrival_time']);
    $price = (int)$_POST['price'];
    $total_seats = (int)$_POST['total_seats'];
    $available_seats = $total_seats;

    $query = "INSERT INTO flights (airline, departure_city, arrival_city, departure_date, departure_time, arrival_time, price, available_seats, total_seats) 
              VALUES ('$airline', '$departure_city', '$arrival_city', '$departure_date', '$departure_time', '$arrival_time', $price, $available_seats, $total_seats)";

    if (mysqli_query($conn, $query)) {
        $message = "✅ Flight added successfully!";
        $messageType = "success";
    } else {
        $message = "❌ Error adding flight: " . mysqli_error($conn);
        $messageType = "error";
    }
}

// Delete flight
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'delete') {
    $flight_id = (int)$_POST['flight_id'];
    $query = "DELETE FROM flights WHERE id = $flight_id";
    
    if (mysqli_query($conn, $query)) {
        $message = "✅ Flight deleted successfully!";
        $messageType = "success";
    } else {
        $message = "❌ Error deleting flight: " . mysqli_error($conn);
        $messageType = "error";
    }
}

// Update flight status
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'update_status') {
    $flight_id = (int)$_POST['flight_id'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $query = "UPDATE flights SET status = '$status' WHERE id = $flight_id";
    
    if (mysqli_query($conn, $query)) {
        $message = "✅ Flight status updated!";
        $messageType = "success";
    } else {
        $message = "❌ Error updating flight: " . mysqli_error($conn);
        $messageType = "error";
    }
}

// Update flight details (edit)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'update') {
    $flight_id = (int)$_POST['flight_id'];
    $airline = mysqli_real_escape_string($conn, $_POST['airline']);
    $departure_city = mysqli_real_escape_string($conn, $_POST['departure_city']);
    $arrival_city = mysqli_real_escape_string($conn, $_POST['arrival_city']);
    $departure_date = mysqli_real_escape_string($conn, $_POST['departure_date']);
    $departure_time = mysqli_real_escape_string($conn, $_POST['departure_time']);
    $arrival_time = mysqli_real_escape_string($conn, $_POST['arrival_time']);
    $price = (int)$_POST['price'];
    $total_seats = (int)$_POST['total_seats'];

    // Fetch old totals to adjust available seats proportionally
    $old_res = mysqli_query($conn, "SELECT total_seats, available_seats FROM flights WHERE id = $flight_id LIMIT 1");
    $old = mysqli_fetch_assoc($old_res);
    $old_total = (int)($old['total_seats'] ?? 0);
    $old_available = (int)($old['available_seats'] ?? 0);
    $delta = $total_seats - $old_total;
    $new_available = $old_available + $delta;
    if ($new_available < 0) $new_available = 0;
    if ($new_available > $total_seats) $new_available = $total_seats;

    $query = "UPDATE flights SET airline = '$airline', departure_city = '$departure_city', arrival_city = '$arrival_city', departure_date = '$departure_date', departure_time = '$departure_time', arrival_time = '$arrival_time', price = $price, total_seats = $total_seats, available_seats = $new_available WHERE id = $flight_id";

    if (mysqli_query($conn, $query)) {
        $message = "✅ Flight updated successfully!";
        $messageType = "success";
    } else {
        $message = "❌ Error updating flight: " . mysqli_error($conn);
        $messageType = "error";
    }
}

// If editing via GET param, load that flight to prefill the form
$edit_flight = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    $res_edit = mysqli_query($conn, "SELECT * FROM flights WHERE id = $edit_id LIMIT 1");
    if ($res_edit && mysqli_num_rows($res_edit) > 0) {
        $edit_flight = mysqli_fetch_assoc($res_edit);
    }
}

// Fetch all flights
$flights_query = "SELECT * FROM flights ORDER BY departure_date DESC, departure_time DESC";
$flights_result = mysqli_query($conn, $flights_query);
$flights = [];
while ($row = mysqli_fetch_assoc($flights_result)) {
    $flights[] = $row;
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Flights - Admin Panel</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
           
  background: linear-gradient(135deg, #efb76a, #df7e4e, #d8923bc8, #ef7d3b);
  background-size: 400% 400%;  height: 100vh; min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px; /* reduced from 30px */
            border-bottom: 3px solid #667eea;
            padding: 8px 0; /* smaller vertical padding so header height is just slightly larger than the font */
        }

        /* Admin navigation */
        .admin-nav {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
        }

        .admin-nav a {
            text-decoration: none;
            padding: 10px 14px;
            border-radius: 8px;
            background: #f1f5ff;
            color: #333;
            font-weight: 600;
            border: 2px solid transparent;
            transition: all 0.2s;
        }

        .admin-nav a:hover {
            background: #e6edff;
            border-color: #c6d1ff;
            transform: translateY(-2px);
        }

        .admin-nav .active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 8px 20px rgba(118,75,162,0.18);
        }
        
        .header h1 {
            color: #667eea;
            font-size: 1.9em; /* slightly smaller so header height remains proportional */
            line-height: 1.1; /* keep tight spacing around the text */
        }
        
        .logout-btn {
            background: #ff4d4d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .logout-btn:hover {
            background: #ff2020;
            transform: translateY(-2px);
        }
        
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
            animation: slideIn 0.3s ease;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .form-section {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            border-left: 5px solid #667eea;
        }
        
        .form-section h2 {
            color: #667eea;
            margin-bottom: 20px;
            font-size: 1.5em;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .form-group input,
        .form-group select {
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
            width: 100%;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .flights-section {
            margin-top: 40px;
        }
        
        .flights-section h2 {
            color: #667eea;
            margin-bottom: 20px;
            font-size: 1.5em;
        }
        
        .flights-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-radius: 10px;
            overflow: hidden;
        }
        
        .flights-table thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .flights-table th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }
        
        .flights-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }
        
        .flights-table tbody tr {
            transition: all 0.3s;
        }
        
        .flights-table tbody tr:hover {
            background: #f8f9fa;
            transform: scale(1.01);
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }
        
        .action-btns {
            display: flex;
            gap: 8px;
        }
        
        .btn-action {
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-delete {
            background: #ff4d4d;
            color: white;
        }
        
        .btn-delete:hover {
            background: #ff2020;
        }
        
        .btn-toggle {
            background: #667eea;
            color: white;
        }
        
        .btn-toggle:hover {
            background: #5568d3;
        }
        
        .empty-message {
            text-align: center;
            padding: 40px;
            color: #999;
            font-size: 16px;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .stat-card h3 {
            font-size: 14px;
            margin-bottom: 10px;
            opacity: 0.9;
        }
        
        .stat-card .number {
            font-size: 32px;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>✈️ Flight Management</h1>
            <form method="POST" action="admin_logout.php" style="margin: 0;">
                <button type="submit" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</button>
            </form>
        </div>

        <!-- Admin Navigation -->
        <div class="admin-nav">
            <a href="admin_flights.php" class="active">Flights</a>
            <a href="admin_hotels.php">Hotels</a>
            <a href="admin_rapido.php">Rapido / Rides</a>
            <a href="admin_reviews.php">Reviews</a>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats">
            <div class="stat-card">
                <h3>Total Flights</h3>
                <div class="number"><?php echo count($flights); ?></div>
            </div>
            <div class="stat-card">
                <h3>Active Flights</h3>
                <div class="number"><?php echo count(array_filter($flights, fn($f) => $f['status'] == 'active')); ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Capacity</h3>
                <div class="number"><?php echo array_sum(array_column($flights, 'total_seats')); ?></div>
            </div>
        </div>

        <!-- Add Flight Form -->
        <div class="form-section">
            <h2><i class="fas fa-plus-circle"></i> Add New Flight</h2>
            <form method="POST" action="">
                <?php if (!empty($edit_flight)): ?>
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="flight_id" value="<?php echo (int)$edit_flight['id']; ?>">
                <?php else: ?>
                    <input type="hidden" name="action" value="add">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="airline">Airline Name</label>
                        <input type="text" id="airline" name="airline" required placeholder="e.g., Air India" value="<?php echo isset($edit_flight) ? htmlspecialchars($edit_flight['airline']) : '';?>">
                    </div>

                    <div class="form-group">
                        <label for="departure_city">Departure City</label>
                        <input type="text" id="departure_city" name="departure_city" required placeholder="e.g., Delhi" value="<?php echo isset($edit_flight) ? htmlspecialchars($edit_flight['departure_city']) : '';?>">
                    </div>

                    <div class="form-group">
                        <label for="arrival_city">Arrival City</label>
                        <input type="text" id="arrival_city" name="arrival_city" required placeholder="e.g., Mumbai" value="<?php echo isset($edit_flight) ? htmlspecialchars($edit_flight['arrival_city']) : '';?>">
                    </div>

                    <div class="form-group">
                        <label for="departure_date">Departure Date</label>
                        <input type="date" id="departure_date" name="departure_date" required value="<?php echo isset($edit_flight) ? htmlspecialchars($edit_flight['departure_date']) : '';?>">
                    </div>

                    <div class="form-group">
                        <label for="departure_time">Departure Time</label>
                        <input type="time" id="departure_time" name="departure_time" required value="<?php echo isset($edit_flight) ? htmlspecialchars($edit_flight['departure_time']) : '';?>">
                    </div>

                    <div class="form-group">
                        <label for="arrival_time">Arrival Time</label>
                        <input type="time" id="arrival_time" name="arrival_time" required value="<?php echo isset($edit_flight) ? htmlspecialchars($edit_flight['arrival_time']) : '';?>">
                    </div>

                    <div class="form-group">
                        <label for="price">Price (₹)</label>
                        <input type="number" id="price" name="price" required min="100" placeholder="e.g., 5000" value="<?php echo isset($edit_flight) ? (int)$edit_flight['price'] : '';?>">
                    </div>

                    <div class="form-group">
                        <label for="total_seats">Total Seats</label>
                        <input type="number" id="total_seats" name="total_seats" required min="1" placeholder="e.g., 180" value="<?php echo isset($edit_flight) ? (int)$edit_flight['total_seats'] : '';?>">
                    </div>
                </div>

                <div style="display:flex;gap:10px;margin-top:12px;align-items:center;">
                    <button type="submit" class="btn-submit"><i class="fas fa-paper-plane"></i> <?php echo isset($edit_flight) ? 'Update Flight' : 'Add Flight'; ?></button>
                    <?php if (!empty($edit_flight)): ?>
                        <a href="admin_flights.php" style="display:inline-block;padding:10px 14px;border-radius:8px;background:#f1f1f1;color:#333;text-decoration:none;border:1px solid #ddd">Cancel Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Flights List -->
        <div class="flights-section">
            <h2><i class="fas fa-list"></i> All Flights</h2>
            
            <?php if (count($flights) > 0): ?>
                <table class="flights-table">
                    <thead>
                        <tr>
                            <th>Airline</th>
                            <th>Route</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Price</th>
                            <th>Seats</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($flights as $flight): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($flight['airline']); ?></strong></td>
                                <td><?php echo htmlspecialchars($flight['departure_city']); ?> → <?php echo htmlspecialchars($flight['arrival_city']); ?></td>
                                <td><?php echo htmlspecialchars($flight['departure_date']); ?></td>
                                <td><?php echo htmlspecialchars($flight['departure_time']); ?> - <?php echo htmlspecialchars($flight['arrival_time']); ?></td>
                                <td><strong>₹<?php echo number_format($flight['price']); ?></strong></td>
                                <td><?php echo htmlspecialchars($flight['available_seats']); ?>/<?php echo htmlspecialchars($flight['total_seats']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $flight['status']; ?>">
                                        <?php echo strtoupper($flight['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="flight_id" value="<?php echo $flight['id']; ?>">
                                            <input type="hidden" name="status" value="<?php echo ($flight['status'] == 'active') ? 'cancelled' : 'active'; ?>">
                                            <button type="submit" class="btn-action btn-toggle">
                                                <?php echo ($flight['status'] == 'active') ? '❌ Cancel' : '✅ Activate'; ?>
                                            </button>
                                        </form>
                                        <a href="admin_flights.php?edit_id=<?php echo $flight['id']; ?>" class="btn-action" style="background:#f0ad4e;color:#fff;border-radius:5px;padding:6px 10px;text-decoration:none">✏️ Edit</a>
                                        
                                        <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this flight?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="flight_id" value="<?php echo $flight['id']; ?>">
                                            <button type="submit" class="btn-action btn-delete">🗑️ Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-message">
                    <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 20px; opacity: 0.5;"></i>
                    <p>No flights found. Add your first flight above!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
