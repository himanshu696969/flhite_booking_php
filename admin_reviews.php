<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit();
}

$host='localhost'; $user='root'; $pass=''; $db='my_db';
$conn = mysqli_connect($host,$user,$pass,$db);
if (!$conn) die('DB connection failed: '.mysqli_connect_error());

// Ensure required table exists, otherwise show helpful message
$check_table = mysqli_query($conn, "SHOW TABLES LIKE 'reviews'");
if (!$check_table || mysqli_num_rows($check_table) == 0) {
    echo "<!doctype html><html><head><meta charset=\"utf-8\"><title>Setup Required</title>"
        ."<link rel=\"stylesheet\" href=\"styles.css\"></head><body>"
        ."<div class=\"container\" style=\"max-width:800px;margin:40px auto;padding:20px;background:#fff;border-radius:8px;\">"
        ."<h2>⚠️ Database Setup Required</h2>"
        ."<p>The <strong>reviews</strong> table does not exist in the database <code>my_db</code>.</p>"
        ."<p>Please run the database setup script to create the required tables and sample data:</p>"
        ."<p><a href=\"setup_database.php\">Run setup_database.php</a></p>"
        ."</div></body></html>";
    mysqli_close($conn);
    exit();
}

// Fetch reviews (most recent first)
$sql = "SELECT * FROM reviews ORDER BY created_at DESC";
$res = mysqli_query($conn,$sql);
$reviews = [];
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        $reviews[] = $r;
    }
}

mysqli_close($conn);
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin - Reviews</title>
<link rel="stylesheet" href="styles.css">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #efb76a, #df7e4e, #d8923bc8, #ef7d3b);
            background-size: 400% 400%; min-height: 100vh; padding: 20px; }
        .container{max-width:1000px;margin:30px auto;background:#fff;padding:20px;border-radius:10px; box-shadow: 0 20px 60px rgba(0,0,0,0.06)}
        .header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }
        .header h2 { color:#667eea }
        .logout-btn { background: #ff4d4d; color: white; border: none; padding: 10px 14px; border-radius: 8px; }
        .admin-nav{display:flex;gap:12px;margin-bottom:12px}
        .admin-nav a{padding:10px 14px;border-radius:8px;background:#f1f5ff;color:#333;text-decoration:none;font-weight:600}
        .admin-nav a:hover{background:#e6edff;transform:translateY(-2px)}
        .admin-nav .active{background:linear-gradient(135deg,#667eea,#764ba2);color:#fff}
        .review{border-bottom:1px solid #eee;padding:12px 0}
        .meta{color:#666;font-size:13px;margin-bottom:6px}
</style>
</head>
<body>
<div class="container">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
        <h2>📋 User Reviews</h2>
        <form method="POST" action="admin_logout.php"><button class="logout-btn">Logout</button></form>
    </div>

    <div class="admin-nav">
        <a href="admin_flights.php">Flights</a>
        <a href="admin_hotels.php">Hotels</a>
        <a href="admin_rapido.php">Rapido</a>
        <a href="admin_reviews.php" class="active">Reviews</a>
    </div>

    <?php if (count($reviews) === 0): ?>
        <p>No reviews yet.</p>
    <?php else: ?>
        <?php foreach ($reviews as $rv): ?>
            <div class="review">
                <div class="meta">
                    <strong><?php echo htmlspecialchars($rv['service_type']); ?></strong> — Service ID: <?php echo htmlspecialchars($rv['service_id']); ?>
                    &nbsp; • &nbsp; Rating: <?php echo (int)$rv['rating']; ?> / 5
                    &nbsp; • &nbsp; <?php echo htmlspecialchars($rv['created_at']); ?>
                </div>
                <div><?php echo nl2br(htmlspecialchars($rv['comment'])); ?></div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</div>
</body>
</html>