<?php
// Database connection
$host = "localhost";
$user = "root";
$pass = "";
$db = "my_db";

// Create connection
$conn = mysqli_connect($host, $user, $pass, $db);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// ---------- Flights table ----------
$sql_flights = "CREATE TABLE IF NOT EXISTS flights (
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

if (mysqli_query($conn, $sql_flights)) {
    echo "✅ Flights table created successfully (or already exists)";
} else {
    echo "❌ Error creating flights table: " . mysqli_error($conn);
}

// Insert sample flights if table is empty
$check_flights = "SELECT COUNT(*) as count FROM flights";
$result = mysqli_query($conn, $check_flights);
$row = mysqli_fetch_assoc($result);

if ($row['count'] == 0) {
    $sample_flights = "INSERT INTO flights (airline, departure_city, arrival_city, departure_date, departure_time, arrival_time, price, available_seats, total_seats, status) VALUES
    ('Air India', 'Delhi', 'Mumbai', '2025-12-20', '10:00:00', '12:30:00', 5000, 180, 180, 'active'),
    ('Indigo', 'Delhi', 'Goa', '2025-12-20', '14:30:00', '17:00:00', 4500, 150, 150, 'active'),
    ('SpiceJet', 'Mumbai', 'Delhi', '2025-12-21', '06:00:00', '08:30:00', 4800, 160, 160, 'active'),
    ('GoAir', 'Delhi', 'Mumbai', '2025-12-21', '16:45:00', '19:15:00', 5200, 175, 175, 'active'),
    ('Air India', 'Bangalore', 'Mumbai', '2025-12-20', '08:00:00', '09:45:00', 4200, 180, 180, 'active'),
    ('Indigo', 'Delhi', 'Bangalore', '2025-12-22', '12:00:00', '14:30:00', 5500, 160, 160, 'active')";
    
    if (mysqli_query($conn, $sample_flights)) {
        echo "<br>✅ Sample flights added successfully";
    } else {
        echo "<br>❌ Error adding sample flights: " . mysqli_error($conn);
    }
}

// ---------- Hotels table ----------
$sql_hotels = "CREATE TABLE IF NOT EXISTS hotels (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  city VARCHAR(100) NOT NULL,
  address VARCHAR(255) DEFAULT NULL,
  price_per_night INT NOT NULL,
  available_rooms INT NOT NULL,
  total_rooms INT NOT NULL,
  rating DECIMAL(2,1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql_hotels)) {
    echo "<br>✅ Hotels table created successfully (or already exists)";
} else {
    echo "<br>❌ Error creating hotels table: " . mysqli_error($conn);
}

// Insert sample hotels if empty
$check_hotels = "SELECT COUNT(*) as count FROM hotels";
$res_hotels = mysqli_query($conn, $check_hotels);
$row_hotels = mysqli_fetch_assoc($res_hotels);

if ($row_hotels['count'] == 0) {
    $sample_hotels = "INSERT INTO hotels (name, city, address, price_per_night, available_rooms, total_rooms, rating) VALUES
    ('Hotel Grand', 'Mumbai', 'Near Marine Drive', 3500, 20, 20, 4.2),
    ('Sea View Resort', 'Goa', 'Calangute Beach Road', 4200, 15, 15, 4.6),
    ('City Inn', 'Delhi', 'Connaught Place', 2800, 25, 25, 4.0)";

    if (mysqli_query($conn, $sample_hotels)) {
        echo "<br>✅ Sample hotels added successfully";
    } else {
        echo "<br>❌ Error adding sample hotels: " . mysqli_error($conn);
    }
}

// Ensure hotels table has an 'image' column for storing image filename
$check_image_col = "SELECT COUNT(*) as cnt FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = '".mysqli_real_escape_string($conn,$db)."' AND TABLE_NAME = 'hotels' AND COLUMN_NAME = 'image'";
$res_check_image = mysqli_query($conn, $check_image_col);
$row_check_image = mysqli_fetch_assoc($res_check_image);
if (isset($row_check_image['cnt']) && (int)$row_check_image['cnt'] == 0) {
    $alter_sql = "ALTER TABLE hotels ADD COLUMN image VARCHAR(255) DEFAULT NULL";
    if (mysqli_query($conn, $alter_sql)) {
        echo "<br>✅ Added 'image' column to hotels table.";
    } else {
        echo "<br>❌ Could not add 'image' column: " . mysqli_error($conn);
    }
}

// ---------- User table ----------
$sql_user = "CREATE TABLE IF NOT EXISTS `user` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `full_name` VARCHAR(150) NOT NULL,
  `email_address` VARCHAR(150) NOT NULL UNIQUE,
  `phone_number` VARCHAR(50) DEFAULT NULL,
  `age` INT DEFAULT NULL,
  `gender` VARCHAR(20) DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if (mysqli_query($conn, $sql_user)) {
    echo "<br>✅ User table created successfully (or already exists)";
} else {
    echo "<br>❌ Error creating user table: " . mysqli_error($conn);
}

// Insert a sample user if table is empty
$check_user = "SELECT COUNT(*) as count FROM user";
$res_user = mysqli_query($conn, $check_user);
$row_user = mysqli_fetch_assoc($res_user);
if ($row_user['count'] == 0) {
    // create a default demo user: demo@skywings.test / DemoPass123
    $demo_email = 'demo@skywings.test';
    $demo_name = 'Demo User';
    $demo_phone = '9999999999';
    $demo_age = 30;
    $demo_gender = 'Other';
    $demo_password = password_hash('DemoPass123', PASSWORD_BCRYPT);
    $insert_demo = "INSERT INTO user (full_name, email_address, phone_number, age, gender, password) VALUES ('" . mysqli_real_escape_string($conn,$demo_name) . "', '" . mysqli_real_escape_string($conn,$demo_email) . "', '" . mysqli_real_escape_string($conn,$demo_phone) . "', " . intval($demo_age) . ", '" . mysqli_real_escape_string($conn,$demo_gender) . "', '" . mysqli_real_escape_string($conn,$demo_password) . "')";
    if (mysqli_query($conn, $insert_demo)) {
        echo "<br>✅ Demo user created: email=demo@skywings.test password=DemoPass123";
    } else {
        echo "<br>❌ Error creating demo user: " . mysqli_error($conn);
    }
}

// ---------- Rapido / Rides table ----------
$sql_rapido = "CREATE TABLE IF NOT EXISTS rapido (
  id INT PRIMARY KEY AUTO_INCREMENT,
  provider VARCHAR(100) NOT NULL,
  city VARCHAR(100) NOT NULL,
  vehicle_type VARCHAR(50) DEFAULT 'bike',
  available INT NOT NULL,
  price_per_km DECIMAL(6,2) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql_rapido)) {
    echo "<br>✅ Rapido table created successfully (or already exists)";
} else {
    echo "<br>❌ Error creating rapido table: " . mysqli_error($conn);
}

// Insert sample rapido entries if empty
$check_rapido = "SELECT COUNT(*) as count FROM rapido";
$res_rapido = mysqli_query($conn, $check_rapido);
$row_rapido = mysqli_fetch_assoc($res_rapido);

if ($row_rapido['count'] == 0) {
    $sample_rapido = "INSERT INTO rapido (provider, city, vehicle_type, available, price_per_km) VALUES
    ('Rapido', 'Bangalore', 'bike', 50, 8.00),
    ('Rapido', 'Delhi', 'bike', 60, 7.50),
    ('FastCabs', 'Mumbai', 'car', 30, 12.00)";

    if (mysqli_query($conn, $sample_rapido)) {
        echo "<br>✅ Sample rapido entries added successfully";
    } else {
        echo "<br>❌ Error adding sample rapido entries: " . mysqli_error($conn);
    }
}

// ---------- Bookings table (generic) ----------
$sql_bookings = "CREATE TABLE IF NOT EXISTS bookings (
  id INT PRIMARY KEY AUTO_INCREMENT,
  user_id INT DEFAULT NULL,
  user_name VARCHAR(150) DEFAULT NULL,
  email VARCHAR(150) DEFAULT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  service_type ENUM('flight','hotel','ride') NOT NULL,
  service_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  payment_method VARCHAR(50) DEFAULT 'none',
  status ENUM('pending','paid','cancelled') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql_bookings)) {
    echo "<br>✅ Bookings table created successfully (or already exists)";
} else {
    echo "<br>❌ Error creating bookings table: " . mysqli_error($conn);
}

// ---------- Reviews table ----------
$sql_reviews = "CREATE TABLE IF NOT EXISTS reviews (
  id INT PRIMARY KEY AUTO_INCREMENT,
  user_id INT DEFAULT NULL,
  service_type ENUM('flight','hotel','ride') NOT NULL,
  service_id INT NOT NULL,
  rating TINYINT NOT NULL,
  comment TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql_reviews)) {
    echo "<br>✅ Reviews table created successfully (or already exists)";
} else {
    echo "<br>❌ Error creating reviews table: " . mysqli_error($conn);
}

// Optionally seed a small review for demo if reviews table empty
$check_reviews = "SELECT COUNT(*) as count FROM reviews";
$res_reviews = mysqli_query($conn, $check_reviews);
$row_reviews = mysqli_fetch_assoc($res_reviews);

if ($row_reviews['count'] == 0) {
    $sample_reviews = "INSERT INTO reviews (user_id, service_type, service_id, rating, comment) VALUES
    (NULL, 'flight', 1, 5, 'Very smooth flight, friendly staff'),
    (NULL, 'hotel', 1, 4, 'Nice rooms, good location'),
    (NULL, 'ride', 3, 5, 'Quick pickup and polite driver')";

    if (mysqli_query($conn, $sample_reviews)) {
        echo "<br>✅ Sample reviews added successfully";
    } else {
        echo "<br>❌ Error adding sample reviews: " . mysqli_error($conn);
    }
}

// ---------- Ensure compatibility columns for reviews ----------
// Add `service` (varchar) if the project expects that column name
$check_service_col = "SELECT COUNT(*) as cnt FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = '".mysqli_real_escape_string($conn,$db)."' AND TABLE_NAME = 'reviews' AND COLUMN_NAME = 'service'";
$res_check_service = mysqli_query($conn, $check_service_col);
$row_check_service = mysqli_fetch_assoc($res_check_service);
if (isset($row_check_service['cnt']) && (int)$row_check_service['cnt'] == 0) {
    $alter_sql = "ALTER TABLE reviews ADD COLUMN service VARCHAR(50) DEFAULT NULL";
    if (mysqli_query($conn, $alter_sql)) {
        echo "<br>✅ Added 'service' column to reviews table.";
        // If service_type exists, populate service from it
        $check_service_type = "SELECT COUNT(*) as cnt FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = '".mysqli_real_escape_string($conn,$db)."' AND TABLE_NAME = 'reviews' AND COLUMN_NAME = 'service_type'";
        $r = mysqli_query($conn, $check_service_type);
        $rr = mysqli_fetch_assoc($r);
        if (isset($rr['cnt']) && (int)$rr['cnt'] > 0) {
            @mysqli_query($conn, "UPDATE reviews SET service = service_type WHERE service IS NULL");
        }
    } else {
        echo "<br>❌ Could not add 'service' column: " . mysqli_error($conn);
    }
}

// Add `booking_id` if some flows expect it
$check_booking_col = "SELECT COUNT(*) as cnt FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = '".mysqli_real_escape_string($conn,$db)."' AND TABLE_NAME = 'reviews' AND COLUMN_NAME = 'booking_id'";
$res_check_booking = mysqli_query($conn, $check_booking_col);
$row_check_booking = mysqli_fetch_assoc($res_check_booking);
if (isset($row_check_booking['cnt']) && (int)$row_check_booking['cnt'] == 0) {
    $alter_sql2 = "ALTER TABLE reviews ADD COLUMN booking_id INT DEFAULT NULL";
    if (mysqli_query($conn, $alter_sql2)) {
        echo "<br>✅ Added 'booking_id' column to reviews table.";
    } else {
        echo "<br>❌ Could not add 'booking_id' column: " . mysqli_error($conn);
    }
}

mysqli_close($conn);
echo "<br><br><strong>✅ Database setup complete! Tables created and sample data inserted.</strong>";
echo "<br><a href='index.html'>← Back to Home</a>";
?>
