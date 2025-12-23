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

// Ensure required table exists, otherwise show helpful message
$check_table = mysqli_query($conn, "SHOW TABLES LIKE 'rapido'");
if (!$check_table || mysqli_num_rows($check_table) == 0) {
    echo "<!doctype html><html><head><meta charset=\"utf-8\"><title>Setup Required</title>"
        ."<link rel=\"stylesheet\" href=\"styles.css\"></head><body>"
        ."<div class=\"container\" style=\"max-width:800px;margin:40px auto;padding:20px;background:#fff;border-radius:8px;\">"
        ."<h2>⚠️ Database Setup Required</h2>"
        ."<p>The <strong>rapido</strong> table does not exist in the database <code>my_db</code>.</p>"
        ."<p>Please run the database setup script to create the required tables and sample data:</p>"
        ."<p><a href=\"setup_database.php\">Run setup_database.php</a></p>"
        ."</div></body></html>";
    mysqli_close($conn);
    exit();
}

$message = "";
$messageType = "";

// Add rapido entry
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'add') {
    $provider = mysqli_real_escape_string($conn, $_POST['provider']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    $vehicle_type = mysqli_real_escape_string($conn, $_POST['vehicle_type']);
    $available = (int)$_POST['available'];
    $price_per_km = (float)$_POST['price_per_km'];

    $query = "INSERT INTO rapido (provider, city, vehicle_type, available, price_per_km) VALUES ('$provider', '$city', '$vehicle_type', $available, $price_per_km)";

    if (mysqli_query($conn, $query)) {
        $message = "✅ Rapido entry added successfully!";
        $messageType = "success";
    } else {
        $message = "❌ Error adding rapido entry: " . mysqli_error($conn);
        $messageType = "error";
    }
}

// Delete rapido entry
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'delete') {
    $rid = (int)$_POST['rid'];
    $query = "DELETE FROM rapido WHERE id = $rid";

    if (mysqli_query($conn, $query)) {
        $message = "✅ Entry deleted successfully!";
        $messageType = "success";
    } else {
        $message = "❌ Error deleting entry: " . mysqli_error($conn);
        $messageType = "error";
    }
}

// Update rapido entry (edit)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'update') {
    $rid = (int)$_POST['rid'];
    $provider = mysqli_real_escape_string($conn, $_POST['provider']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    $vehicle_type = mysqli_real_escape_string($conn, $_POST['vehicle_type']);
    $available = (int)$_POST['available'];
    $price_per_km = (float)$_POST['price_per_km'];

    $query = "UPDATE rapido SET provider = '$provider', city = '$city', vehicle_type = '$vehicle_type', available = $available, price_per_km = $price_per_km WHERE id = $rid";

    if (mysqli_query($conn, $query)) {
        $message = "✅ Entry updated successfully!";
        $messageType = "success";
    } else {
        $message = "❌ Error updating entry: " . mysqli_error($conn);
        $messageType = "error";
    }
}

// Fetch rapido entries
$rapido_query = "SELECT * FROM rapido ORDER BY id DESC";
$rapido_result = mysqli_query($conn, $rapido_query);
$rides = [];
while ($row = mysqli_fetch_assoc($rapido_result)) {
    $rides[] = $row;
}

// If editing via GET param, load that ride to prefill the form
$edit_ride = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    $res_edit = mysqli_query($conn, "SELECT * FROM rapido WHERE id = $edit_id LIMIT 1");
    if ($res_edit && mysqli_num_rows($res_edit) > 0) {
        $edit_ride = mysqli_fetch_assoc($res_edit);
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rapido / Rides - Admin Panel</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
          background: linear-gradient(135deg, #efb76a, #df7e4e, #d8923bc8, #ef7d3b);
          background-size: 400% 400%; min-height: 100vh; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; background: white; border-radius: 15px; padding: 30px; box-shadow: 0 20px 60px rgba(0,0,0,0.15); }
        .header { display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; border-bottom:3px solid #667eea; padding:8px 0; }
        .header h1 { color: #667eea; font-size: 1.9em; line-height:1.1 }
        .logout-btn { background: #ff4d4d; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 14px; }
        .logout-btn:hover { background:#ff2020 }

        /* Admin navigation */
        .admin-nav { display:flex; gap:12px; margin-bottom:20px; }
        .admin-nav a { text-decoration:none; padding:10px 14px; border-radius:8px; background:#f1f5ff; color:#333; font-weight:600; border:2px solid transparent; transition: all 0.2s; }
        .admin-nav a:hover { background:#e6edff; border-color:#c6d1ff; transform: translateY(-2px); }
        .admin-nav .active { background: linear-gradient(135deg,#667eea 0%, #764ba2 100%); color:white; box-shadow: 0 8px 20px rgba(118,75,162,0.18); }

        .form-section { background:#f8f9fa; padding:25px; border-radius:10px; margin-bottom:30px; border-left:5px solid #667eea; }
        .form-section h2 { color:#667eea; margin-bottom:20px; font-size:1.2em }
        .form-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:15px; }
        .form-grid input { padding:12px; border:2px solid #ddd; border-radius:8px }
        .btn-submit { background: linear-gradient(135deg,#667eea,#764ba2); color:white; border:none; padding:12px 30px; border-radius:8px; cursor:pointer; font-weight:600 }

        table { width:100%; border-collapse:collapse; margin-top:12px; background:white; box-shadow: 0 4px 15px rgba(0,0,0,0.06); border-radius:8px; overflow:hidden }
        th, td { padding:12px 15px; border-bottom:1px solid #eee; text-align:left }
        .btn-delete { background:#ff4d4d; color:white; padding:8px 12px; border:none; border-radius:6px; cursor:pointer }
        .empty-message { text-align:center; padding:40px; color:#999 }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏍️ Rapido / Rides Management</h1>
            <form method="POST" action="admin_logout.php" style="margin:0;"><button type="submit" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</button></form>
        </div>

        <div class="admin-nav">
            <a href="admin_flights.php">Flights</a>
            <a href="admin_hotels.php">Hotels</a>
            <a href="admin_rapido.php" class="active">Rapido / Rides</a>
            <a href="admin_reviews.php">Reviews</a>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="form-section">
            <h2><?php echo !empty($edit_ride) ? 'Edit Ride Entry' : 'Add New Ride Entry'; ?></h2>
            <form method="POST" action="">
                <?php if (!empty($edit_ride)): ?>
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="rid" value="<?php echo (int)$edit_ride['id']; ?>">
                <?php else: ?>
                    <input type="hidden" name="action" value="add">
                <?php endif; ?>
                <div class="form-grid">
                    <input type="text" name="provider" placeholder="Provider (e.g., Rapido)" required value="<?php echo isset($edit_ride) ? htmlspecialchars($edit_ride['provider']) : ''; ?>">
                    <input type="text" name="city" placeholder="City" required value="<?php echo isset($edit_ride) ? htmlspecialchars($edit_ride['city']) : ''; ?>">
                    <input type="text" name="vehicle_type" placeholder="Vehicle type (bike/car)" required value="<?php echo isset($edit_ride) ? htmlspecialchars($edit_ride['vehicle_type']) : ''; ?>">
                    <input type="number" name="available" placeholder="Available vehicles" required value="<?php echo isset($edit_ride) ? (int)$edit_ride['available'] : ''; ?>">
                    <input type="number" step="0.01" name="price_per_km" placeholder="Price per km" required value="<?php echo isset($edit_ride) ? (float)$edit_ride['price_per_km'] : ''; ?>">
                </div>
                <div style="margin-top:12px;display:flex;gap:10px;align-items:center;"><button class="btn-submit" type="submit"><?php echo !empty($edit_ride) ? 'Update Entry' : 'Add Entry'; ?></button>
                    <?php if (!empty($edit_ride)): ?><a href="admin_rapido.php" style="display:inline-block;padding:10px 14px;border-radius:8px;background:#f1f1f1;color:#333;text-decoration:none;border:1px solid #ddd">Cancel Edit</a><?php endif; ?></div>
            </form>
        </div>

        <h2>All Ride Entries</h2>
        <?php if (count($rides) > 0): ?>
            <table>
                <thead><tr><th>Provider</th><th>City</th><th>Vehicle</th><th>Available</th><th>Price/km</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach($rides as $r): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($r['provider']); ?></td>
                            <td><?php echo htmlspecialchars($r['city']); ?></td>
                            <td><?php echo htmlspecialchars($r['vehicle_type']); ?></td>
                            <td><?php echo htmlspecialchars($r['available']); ?></td>
                            <td>₹<?php echo number_format($r['price_per_km'],2); ?></td>
                            <td>
                                <a href="admin_rapido.php?edit_id=<?php echo $r['id']; ?>" class="btn-action" style="background:#f0ad4e;color:#fff;border-radius:5px;padding:6px 10px;text-decoration:none;margin-right:6px">✏️ Edit</a>
                                <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Delete this entry?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="rid" value="<?php echo $r['id']; ?>">
                                    <button type="submit" class="btn-delete">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No ride entries found.</p>
        <?php endif; ?>

    </div>
</body>
</html>