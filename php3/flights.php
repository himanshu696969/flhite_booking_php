<?php
session_start();

// Database connection
$host = "localhost";
$user = "root";
$pass = "";
$db = "my_db";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Create flights table if it doesn't exist
$create_table_sql = "CREATE TABLE IF NOT EXISTS flights (
  id INT PRIMARY KEY AUTO_INCREMENT,
  airline VARCHAR(100) NOT NULL,
  departure_city VARCHAR(100) NOT NULL,
  arrival_city VARCHAR(100) NOT NULL,
  departure_date DATE NOT NULL,
  departure_time TIME NOT NULL,
  arrival_time TIME NOT NULL,
  price INT NOT NULL,
  available_seats INT NOT NULL,
  total_seats INT NOT NULL,
  status ENUM('active', 'cancelled') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

mysqli_query($conn, $create_table_sql);

// Insert sample flights if table is empty
$check_count = "SELECT COUNT(*) as count FROM flights";
$result = mysqli_query($conn, $check_count);
$row = mysqli_fetch_assoc($result);

if ($row['count'] == 0) {
    $sample_data = "INSERT INTO flights (airline, departure_city, arrival_city, departure_date, departure_time, arrival_time, price, available_seats, total_seats, status) VALUES
    ('Air India', 'Delhi', 'Mumbai', '2025-12-20', '10:00:00', '12:30:00', 5000, 180, 180, 'active'),
    ('Indigo', 'Delhi', 'Goa', '2025-12-20', '14:30:00', '17:00:00', 4500, 150, 150, 'active'),
    ('SpiceJet', 'Mumbai', 'Delhi', '2025-12-21', '06:00:00', '08:30:00', 4800, 160, 160, 'active'),
    ('GoAir', 'Delhi', 'Mumbai', '2025-12-21', '16:45:00', '19:15:00', 5200, 175, 175, 'active'),
    ('Air India', 'Bangalore', 'Mumbai', '2025-12-20', '08:00:00', '09:45:00', 4200, 180, 180, 'active'),
    ('Indigo', 'Delhi', 'Bangalore', '2025-12-22', '12:00:00', '14:30:00', 5500, 160, 160, 'active')";
    
    mysqli_query($conn, $sample_data);
}

// Fetch all active flights
$flights_query = "SELECT * FROM flights WHERE status = 'active' ORDER BY departure_date ASC, departure_time ASC";
$flights_result = mysqli_query($conn, $flights_query);
$flights = [];
while ($row = mysqli_fetch_assoc($flights_result)) {
    $flights[] = $row;
}

// Search and filter flights
$filtered_flights = $flights;

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['search_flights'])) {
    $from = isset($_POST['from']) ? strtolower($_POST['from']) : '';
    $to = isset($_POST['to']) ? strtolower($_POST['to']) : '';
    $date = isset($_POST['travel_date']) ? $_POST['travel_date'] : '';

    $filtered_flights = array_filter($flights, function($flight) use ($from, $to, $date) {
        $match_from = empty($from) || stripos($flight['departure_city'], $from) !== false;
        $match_to = empty($to) || stripos($flight['arrival_city'], $to) !== false;
        $match_date = empty($date) || $flight['departure_date'] == $date;
        
        return $match_from && $match_to && $match_date;
    });
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Flights - SkyWings</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            
  background: linear-gradient(135deg, #efb76a, #df7e4e, #d8923bc8, #ef7d3b);
  background-size: 400% 400%; }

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

        .form-group input {
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-group input:focus {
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

        .flights-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .flight-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s;
            border-top: 5px solid #667eea;
        }

        .flight-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .flight-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .airline-name {
            font-weight: 700;
            font-size: 16px;
            color: #333;
        }

        .flight-price {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 16px;
        }

        .flight-times {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding: 15px 0;
            border-top: 1px solid #eee;
            border-bottom: 1px solid #eee;
        }

        .time-section {
            text-align: center;
        }

        .time {
            font-size: 20px;
            font-weight: 700;
            color: #333;
        }

        .city {
            font-size: 14px;
            color: #666;
            margin-top: 5px;
        }

        .duration {
            text-align: center;
            color: #667eea;
            font-weight: 600;
            font-size: 12px;
        }

        .flight-details {
            font-size: 13px;
            color: #666;
            margin-bottom: 12px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
        }

        .seats-available {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 5px;
            font-weight: 600;
            text-align: center;
            margin-bottom: 12px;
            font-size: 14px;
        }

        .seats-available.low {
            background: #fff3cd;
            color: #856404;
        }

        .seats-available.full {
            background: #f8d7da;
            color: #721c24;
        }

        .book-btn {
            width: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
        }

        .book-btn:hover:not(:disabled) {
            transform: scale(1.02);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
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

        .results-info {
            background: white;
            padding: 15px 30px;
            border-radius: 10px;
            margin-bottom: 20px;
            color: #667eea;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>✈️ Find Your Flight</h1>
            <a href="index.html" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Home</a>
        </div>

        <!-- Search Section -->
        <div class="search-section">
            <h2><i class="fas fa-search"></i> Search Flights</h2>
            <form method="POST" class="search-form">
                <div class="form-group">
                    <label for="from">From</label>
                    <input type="text" id="from" name="from" placeholder="Departure City" value="<?php echo isset($_POST['from']) ? htmlspecialchars($_POST['from']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="to">To</label>
                    <input type="text" id="to" name="to" placeholder="Arrival City" value="<?php echo isset($_POST['to']) ? htmlspecialchars($_POST['to']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="travel_date">Travel Date</label>
                    <input type="date" id="travel_date" name="travel_date" value="<?php echo isset($_POST['travel_date']) ? htmlspecialchars($_POST['travel_date']) : ''; ?>">
                </div>
                
                <button type="submit" name="search_flights" class="search-btn"><i class="fas fa-search"></i> Search</button>
            </form>
        </div>

        <!-- Results Info -->
        <?php if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['search_flights'])): ?>
            <div class="results-info">
                <i class="fas fa-info-circle"></i> Found <?php echo count($filtered_flights); ?> flight(s)
            </div>
        <?php endif; ?>

        <!-- Flights Display -->
        <div class="flights-grid">
            <?php if (count($filtered_flights) > 0): ?>
                <?php foreach ($filtered_flights as $flight): 
                    $seats_status = 'available';
                    if ($flight['available_seats'] == 0) {
                        $seats_status = 'full';
                    } elseif ($flight['available_seats'] <= 10) {
                        $seats_status = 'low';
                    }
                ?>
                    <div class="flight-card">
                        <div class="flight-header">
                            <div class="airline-name"><?php echo htmlspecialchars($flight['airline']); ?></div>
                            <div class="flight-price">₹<?php echo number_format($flight['price']); ?></div>
                        </div>

                        <div class="flight-times">
                            <div class="time-section">
                                <div class="time"><?php echo htmlspecialchars(date('H:i', strtotime($flight['departure_time']))); ?></div>
                                <div class="city"><?php echo htmlspecialchars($flight['departure_city']); ?></div>
                            </div>
                            <div class="duration">
                                <i class="fas fa-arrow-right"></i>
                            </div>
                            <div class="time-section">
                                <div class="time"><?php echo htmlspecialchars(date('H:i', strtotime($flight['arrival_time']))); ?></div>
                                <div class="city"><?php echo htmlspecialchars($flight['arrival_city']); ?></div>
                            </div>
                        </div>

                        <div class="flight-details">
                            <strong>Date:</strong> <?php echo htmlspecialchars($flight['departure_date']); ?><br>
                            <strong>Flight:</strong> <?php echo htmlspecialchars($flight['airline']); ?><br>
                            <strong>Route:</strong> <?php echo htmlspecialchars($flight['departure_city']); ?> → <?php echo htmlspecialchars($flight['arrival_city']); ?>
                        </div>

                        <div class="seats-available <?php echo $seats_status; ?>">
                            <?php if ($seats_status == 'full'): ?>
                                ❌ No Seats Available
                            <?php elseif ($seats_status == 'low'): ?>
                                ⚠️ Only <?php echo $flight['available_seats']; ?> seats left!
                            <?php else: ?>
                                ✅ <?php echo $flight['available_seats']; ?> seats available
                            <?php endif; ?>
                        </div>

                        <?php if ($flight['available_seats'] > 0): ?>
                            <a class="book-btn" href="book_flight_v2.php?flight_id=<?php echo $flight['id']; ?>">✈️ Book Now</a>
                        <?php else: ?>
                            <button class="book-btn" disabled>❌ Sold Out</button>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-message" style="grid-column: 1 / -1;">
                    <i class="fas fa-search"></i>
                    <p><?php echo ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['search_flights'])) ? 'No flights found matching your search criteria.' : 'Search for flights to see available options.'; ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    
</body>
</html>
