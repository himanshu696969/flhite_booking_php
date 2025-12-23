<?php
session_start();
// Allow browsing rides without login; booking page will request guest details or use session info

// Connect to DB and fetch rapido rides
$host = "localhost";
$user = "root";
$pass = "";
$db = "my_db";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

$from = isset($_POST['from']) ? trim(mysqli_real_escape_string($conn, $_POST['from'])) : '';
$ride_type = isset($_POST['ride_type']) ? trim(mysqli_real_escape_string($conn, $_POST['ride_type'])) : '';

$where = [];
if ($from !== '') {
    $where[] = "city LIKE '%" . mysqli_real_escape_string($conn, $from) . "%'";
}
if ($ride_type !== '') {
    $where[] = "vehicle_type = '" . mysqli_real_escape_string($conn, $ride_type) . "'";
}

$sql = "SELECT * FROM rapido";
if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}

$res = mysqli_query($conn, $sql);
$rides = [];
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        // normalize fields used by the template
        $r['type'] = ucfirst($r['vehicle_type']);
        $r['from'] = $r['city'];
        $r['to'] = $r['city'] . ' Center';
        // approximate distance and time for UI (developer can replace with real values later)
        $r['distance'] = isset($r['distance']) ? $r['distance'] : 10;
        $r['price'] = isset($r['price_per_km']) ? round($r['price_per_km'] * 10) : 100;
        $r['time'] = isset($r['time']) ? $r['time'] : '20 mins';
        $rides[] = $r;
    }
}

$filtered_rides = $rides;

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapido Rides - SkyWings</title>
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
  background-size: 400% 400%;  min-height: 100vh;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: white;
            padding: 20px 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            color: #667eea;
            font-size: 1.8em;
        }

        .back-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s;
        }

        .back-btn:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }

        .search-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .search-section h2 {
            color: #667eea;
            margin-bottom: 20px;
            font-size: 1.3em;
        }

        .search-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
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

        .search-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
            align-self: flex-end;
        }

        .search-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .rides-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .ride-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s;
            border-left: 5px solid #667eea;
        }

        .ride-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .ride-type-badge {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 12px;
            margin-bottom: 12px;
        }

        .ride-route {
            font-size: 16px;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .ride-route i {
            color: #667eea;
        }

        .ride-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin: 15px 0;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 8px;
            font-size: 13px;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
        }

        .detail-item i {
            color: #667eea;
            width: 16px;
        }

        .ride-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .ride-price {
            font-size: 20px;
            font-weight: 700;
            color: #667eea;
        }

        .book-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
        }

        .book-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .book-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        .empty-message {
            background: white;
            padding: 60px 20px;
            border-radius: 10px;
            text-align: center;
            color: #999;
        }

        .empty-message i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.3;
        }

        .empty-message p {
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏍️ Rapido Rides</h1>
            <a href="index.html" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Home</a>
        </div>

        <!-- Search Section -->
        <div class="search-section">
            <h2><i class="fas fa-search"></i> Book Your Ride</h2>
            <form method="POST" class="search-form">
                <div class="form-group">
                    <label for="from">From Location</label>
                    <input type="text" id="from" name="from" placeholder="City name" value="<?php echo isset($_POST['from']) ? htmlspecialchars($_POST['from']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="ride_type">Ride Type</label>
                    <select id="ride_type" name="ride_type">
                        <option value="">All Types</option>
                        <option value="Bike" <?php echo isset($_POST['ride_type']) && $_POST['ride_type'] === 'Bike' ? 'selected' : ''; ?>>🏍️ Bike</option>
                        <option value="Auto" <?php echo isset($_POST['ride_type']) && $_POST['ride_type'] === 'Auto' ? 'selected' : ''; ?>>🛵 Auto</option>
                    </select>
                </div>
                
                <button type="submit" name="search_rides" class="search-btn"><i class="fas fa-search"></i> Search</button>
            </form>
        </div>

        <!-- Rides Display -->
        <div class="rides-grid">
            <?php if (count($filtered_rides) > 0): ?>
                <?php foreach ($filtered_rides as $ride): ?>
                    <div class="ride-card">
                        <div class="ride-type-badge">
                            <?php echo $ride['type'] === 'Bike' ? '🏍️' : '🛵'; ?> <?php echo htmlspecialchars($ride['type']); ?>
                        </div>

                        <div class="ride-route">
                            <span><?php echo htmlspecialchars($ride['from']); ?></span>
                            <i class="fas fa-arrow-right"></i>
                            <span><?php echo htmlspecialchars($ride['to']); ?></span>
                        </div>

                        <div class="ride-details">
                            <div class="detail-item">
                                <i class="fas fa-map-signs"></i>
                                <span><?php echo htmlspecialchars($ride['distance']); ?> km</span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-clock"></i>
                                <span><?php echo htmlspecialchars($ride['time']); ?></span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-car"></i>
                                <span><?php echo htmlspecialchars($ride['available']); ?> Available</span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-star"></i>
                                <span>4.8 Rating</span>
                            </div>
                        </div>

                        <div class="ride-footer">
                            <div class="ride-price">₹<?php echo number_format($ride['price']); ?></div>
                            <a class="book-btn" href="book_ride_v2.php?ride_id=<?php echo $ride['id']; ?>">🚗 Book Now</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-message" style="grid-column: 1 / -1;">
                    <i class="fas fa-search"></i>
                    <p>No rides found for your location. Try a different search.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    
</body>
</html>
