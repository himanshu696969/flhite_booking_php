<?php
session_start();
// Browsing hotels does not require login; users may search first, then book (booking page will accept guest info)

$host = "localhost";
$user = "root";
$pass = "";
$db = "my_db";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Build query based on search filters
$search_city = isset($_POST['location']) ? trim(mysqli_real_escape_string($conn, $_POST['location'])) : '';
$price_range = (isset($_POST['price_range']) && $_POST['price_range'] !== '') ? (int)$_POST['price_range'] : 0;

$where = [];
if ($search_city !== '') {
    $where[] = "city LIKE '%" . mysqli_real_escape_string($conn, $search_city) . "%'";
}
if ($price_range > 0) {
    $where[] = "price_per_night <= $price_range";
}

$sql = "SELECT * FROM hotels";
if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}

$res = mysqli_query($conn, $sql);
$hotels = [];
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        // Normalize keys used in templates
        $r['location'] = $r['city'];
        $r['price'] = $r['price_per_night'];
        if (!isset($r['rating'])) $r['rating'] = 0;
        if (!isset($r['amenities'])) $r['amenities'] = $r['address'] ?? '';
        // Build a safe image URL only if the file exists or it's an absolute URL.
        $imgUrl = '';
        if (!empty($r['image'])) {
            $imgVal = $r['image'];
            // If image appears to be a full URL, trust it (do not validate remote availability here)
            if (preg_match('#^https?://#i', $imgVal) || strpos($imgVal, '//') === 0) {
                $imgUrl = $imgVal;
            } else {
                // Check local images folder for the file
                $localPath = __DIR__ . '/images/' . $imgVal;
                if (file_exists($localPath) && is_file($localPath)) {
                    $imgUrl = 'images/' . $imgVal;
                }
            }
        }
        // If no valid image found, leave empty to avoid showing broken image
        $r['image_url'] = $imgUrl;
        $hotels[] = $r;
    }
}

$filtered_hotels = $hotels;

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotel Reservations - SkyWings</title>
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
  background-size: 400% 400%; min-height: 100vh;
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

        .hotels-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .hotel-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s;
            border-top: 5px solid #667eea;
        }

        .hotel-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .hotel-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: #f0f0f0;
        }

        .hotel-content {
            padding: 20px;
        }

        .hotel-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 12px;
        }

        .hotel-name {
            font-weight: 700;
            font-size: 16px;
            color: #333;
            margin: 0 0 5px 0;
        }

        .hotel-location {
            font-size: 13px;
            color: #666;
            margin-bottom: 10px;
        }

        .hotel-rating {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 14px;
        }

        .hotel-amenities {
            font-size: 13px;
            color: #666;
            margin: 12px 0;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
        }

        .hotel-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .hotel-price {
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
            <h1>🏨 Hotel Reservations</h1>
            <a href="index.html" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Home</a>
        </div>

        <!-- Search Section -->
        <div class="search-section">
            <h2><i class="fas fa-search"></i> Find Your Hotel</h2>
            <form method="POST" class="search-form">
                <div class="form-group">
                    <label for="location">Location</label>
                    <input type="text" id="location" name="location" placeholder="City name" value="<?php echo isset($_POST['location']) ? htmlspecialchars($_POST['location']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="price_range">Max Price (₹)</label>
                    <input type="number" id="price_range" name="price_range" placeholder="Budget" value="<?php echo isset($_POST['price_range']) ? htmlspecialchars($_POST['price_range']) : ''; ?>">
                </div>
                
                <button type="submit" name="search_hotels" class="search-btn"><i class="fas fa-search"></i> Search</button>
            </form>
        </div>

        <!-- Hotels Display -->
        <div class="hotels-grid">
            <?php if (count($filtered_hotels) > 0): ?>
                <?php foreach ($filtered_hotels as $hotel): ?>
                    <div class="hotel-card">
                        <?php if (!empty($hotel['image_url'])): ?>
                            <img src="<?php echo htmlspecialchars($hotel['image_url']); ?>" alt="<?php echo htmlspecialchars($hotel['name']); ?>" class="hotel-image">
                        <?php endif; ?>
                        
                        <div class="hotel-content">
                            <div class="hotel-header">
                                <div>
                                    <h3 class="hotel-name"><?php echo htmlspecialchars($hotel['name']); ?></h3>
                                    <p class="hotel-location"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($hotel['location']); ?></p>
                                </div>
                                <div class="hotel-rating">⭐ <?php echo htmlspecialchars($hotel['rating']); ?></div>
                            </div>

                            <div class="hotel-amenities">
                                <strong>Amenities:</strong><br>
                                <?php echo htmlspecialchars($hotel['amenities']); ?>
                            </div>

                                <div class="hotel-footer">
                                <div class="hotel-price">₹<?php echo number_format($hotel['price']); ?></div>
                                <a href="book_hotel_v2.php?hotel_id=<?php echo $hotel['id']; ?>" class="book-btn">🔖 Book Now</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-message" style="grid-column: 1 / -1;">
                    <i class="fas fa-search"></i>
                    <p>No hotels found matching your criteria. Try different filters.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    
</body>
</html>
