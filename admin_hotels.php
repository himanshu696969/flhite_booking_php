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
$check_table = mysqli_query($conn, "SHOW TABLES LIKE 'hotels'");
if (!$check_table || mysqli_num_rows($check_table) == 0) {
    echo "<!doctype html><html><head><meta charset=\"utf-8\"><title>Setup Required</title>"
        ."<link rel=\"stylesheet\" href=\"styles.css\"></head><body>"
        ."<div class=\"container\" style=\"max-width:800px;margin:40px auto;padding:20px;background:#fff;border-radius:8px;\">"
        ."<h2>⚠️ Database Setup Required</h2>"
        ."<p>The <strong>hotels</strong> table does not exist in the database <code>my_db</code>.</p>"
        ."<p>Please run the database setup script to create the required tables and sample data:</p>"
        ."<p><a href=\"setup_database.php\">Run setup_database.php</a></p>"
        ."</div></body></html>";
    mysqli_close($conn);
    exit();
}

$message = "";
$messageType = "";

// Detect whether the `image` column exists in `hotels` table to avoid SQL errors
$has_image_column = false;
$col_check = mysqli_query($conn, "SHOW COLUMNS FROM hotels LIKE 'image'");
if ($col_check && mysqli_num_rows($col_check) > 0) {
    $has_image_column = true;
}

// Add hotel
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'add') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $price = (int)$_POST['price_per_night'];
    $total_rooms = (int)$_POST['total_rooms'];
    $available_rooms = $total_rooms;


    $name_q = "'" . $name . "'";
    $city_q = "'" . $city . "'";
    $address_q = "'" . $address . "'";

    // If the DB supports an image column, handle upload and include it in INSERT
    if ($has_image_column) {
        $image_db = null;
        $upload_dir = __DIR__ . '/images/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $f = $_FILES['image'];
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','gif'])) {
                $newname = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                $dest = $upload_dir . $newname;
                if (move_uploaded_file($f['tmp_name'], $dest)) {
                    $image_db = $newname;
                }
            }
        }
        $image_q = $image_db !== null ? "'" . mysqli_real_escape_string($conn, $image_db) . "'" : "NULL";
        $query = "INSERT INTO hotels (name, city, address, price_per_night, available_rooms, total_rooms, image) VALUES ($name_q, $city_q, $address_q, $price, $available_rooms, $total_rooms, $image_q)";
    } else {
        // No image column in DB, insert without image
        $query = "INSERT INTO hotels (name, city, address, price_per_night, available_rooms, total_rooms) VALUES ($name_q, $city_q, $address_q, $price, $available_rooms, $total_rooms)";
    }

    if (mysqli_query($conn, $query)) {
        $message = "✅ Hotel added successfully!";
        $messageType = "success";
    } else {
        $message = "❌ Error adding hotel: " . mysqli_error($conn);
        $messageType = "error";
    }
}

// Delete hotel
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'delete') {
    $hotel_id = (int)$_POST['hotel_id'];
    // remove any uploaded image file for this hotel (only if column exists)
    if ($has_image_column) {
        $res_img = mysqli_query($conn, "SELECT image FROM hotels WHERE id = $hotel_id LIMIT 1");
        if ($res_img && mysqli_num_rows($res_img) > 0) {
            $r = mysqli_fetch_assoc($res_img);
            if (!empty($r['image'])) {
                $file = __DIR__ . '/images/' . $r['image'];
                if (file_exists($file)) @unlink($file);
            }
        }
    }

    $query = "DELETE FROM hotels WHERE id = $hotel_id";

    if (mysqli_query($conn, $query)) {
        $message = "✅ Hotel deleted successfully!";
        $messageType = "success";
    } else {
        $message = "❌ Error deleting hotel: " . mysqli_error($conn);
        $messageType = "error";
    }
}

// Remove image for a hotel (without deleting the hotel)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'remove_image') {
    $hotel_id = (int)$_POST['hotel_id'];
    if ($has_image_column) {
        $res_img = mysqli_query($conn, "SELECT image FROM hotels WHERE id = $hotel_id LIMIT 1");
        if ($res_img && mysqli_num_rows($res_img) > 0) {
            $r = mysqli_fetch_assoc($res_img);
            if (!empty($r['image'])) {
                $file = __DIR__ . '/images/' . $r['image'];
                if (file_exists($file)) @unlink($file);
            }
        }
        $upd = mysqli_query($conn, "UPDATE hotels SET image = NULL WHERE id = $hotel_id");
    } else {
        $upd = false;
    }
    if ($upd) {
        $message = "✅ Image removed successfully for hotel ID $hotel_id.";
        $messageType = 'success';
    } else {
        $message = "❌ Could not remove image: " . mysqli_error($conn);
        $messageType = 'error';
    }
}

// Update hotel (edit)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'update') {
    $hotel_id = (int)$_POST['hotel_id'];
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $price = (int)$_POST['price_per_night'];
    $total_rooms = (int)$_POST['total_rooms'];

    // Fetch old totals to adjust available rooms proportionally
    $old_res = mysqli_query($conn, "SELECT total_rooms, available_rooms FROM hotels WHERE id = $hotel_id LIMIT 1");
    $old = mysqli_fetch_assoc($old_res);
    $old_total = (int)($old['total_rooms'] ?? 0);
    $old_available = (int)($old['available_rooms'] ?? 0);
    $delta = $total_rooms - $old_total;
    $new_available = $old_available + $delta;
    if ($new_available < 0) $new_available = 0;
    if ($new_available > $total_rooms) $new_available = $total_rooms;

    // handle image upload for update
    $image_update_sql = '';
    if ($has_image_column) {
        $upload_dir = __DIR__ . '/images/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $f = $_FILES['image'];
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','gif'])) {
                // delete old image if exists
                $old_res_img = mysqli_query($conn, "SELECT image FROM hotels WHERE id = $hotel_id LIMIT 1");
                if ($old_res_img && mysqli_num_rows($old_res_img) > 0) {
                    $old_r = mysqli_fetch_assoc($old_res_img);
                    if (!empty($old_r['image'])) {
                        $old_file = $upload_dir . $old_r['image'];
                        if (file_exists($old_file)) @unlink($old_file);
                    }
                }
                $newname = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                $dest = $upload_dir . $newname;
                if (move_uploaded_file($f['tmp_name'], $dest)) {
                    $image_update_sql = ", image = '" . mysqli_real_escape_string($conn, $newname) . "'";
                }
            }
        }
    }

    $query = "UPDATE hotels SET name = '$name', city = '$city', address = '$address', price_per_night = $price, total_rooms = $total_rooms, available_rooms = $new_available" . $image_update_sql . " WHERE id = $hotel_id";

    if (mysqli_query($conn, $query)) {
        $message = "✅ Hotel updated successfully!";
        $messageType = "success";
    } else {
        $message = "❌ Error updating hotel: " . mysqli_error($conn);
        $messageType = "error";
    }
}

// Image uploads are managed separately; do not show default images when none are uploaded.

// Fetch hotels
$hotels_query = "SELECT * FROM hotels ORDER BY id DESC";
$hotels_result = mysqli_query($conn, $hotels_query);
$hotels = [];
while ($row = mysqli_fetch_assoc($hotels_result)) {
    $hotels[] = $row;
}

// If editing via GET param, load that hotel to prefill the form
$edit_hotel = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    $res_edit = mysqli_query($conn, "SELECT * FROM hotels WHERE id = $edit_id LIMIT 1");
    if ($res_edit && mysqli_num_rows($res_edit) > 0) {
        $edit_hotel = mysqli_fetch_assoc($res_edit);
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Hotels - Admin Panel</title>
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
            <h1>🏨 Hotel Management</h1>
            <form method="POST" action="admin_logout.php" style="margin:0;"><button type="submit" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</button></form>
        </div>

        <div class="admin-nav">
            <a href="admin_flights.php">Flights</a>
            <a href="admin_hotels.php" class="active">Hotels</a>
            <a href="admin_rapido.php">Rapido / Rides</a>
            <a href="admin_reviews.php">Reviews</a>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="form-section">
            <h2><?php echo !empty($edit_hotel) ? 'Edit Hotel' : 'Add New Hotel'; ?></h2>
            <form method="POST" action="" enctype="multipart/form-data">
                <?php if (!empty($edit_hotel)): ?>
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="hotel_id" value="<?php echo (int)$edit_hotel['id']; ?>">
                <?php else: ?>
                    <input type="hidden" name="action" value="add">
                <?php endif; ?>
                <div class="form-grid">
                    <input type="text" name="name" placeholder="Hotel Name" required value="<?php echo isset($edit_hotel) ? htmlspecialchars($edit_hotel['name']) : ''; ?>">
                    <input type="text" name="city" placeholder="City" required value="<?php echo isset($edit_hotel) ? htmlspecialchars($edit_hotel['city']) : ''; ?>">
                    <input type="text" name="address" placeholder="Address" value="<?php echo isset($edit_hotel) ? htmlspecialchars($edit_hotel['address']) : ''; ?>">
                    <input type="number" name="price_per_night" placeholder="Price per night" required value="<?php echo isset($edit_hotel) ? (int)$edit_hotel['price_per_night'] : ''; ?>">
                    <input type="number" name="total_rooms" placeholder="Total rooms" required value="<?php echo isset($edit_hotel) ? (int)$edit_hotel['total_rooms'] : ''; ?>">
                    <!-- Image upload removed per admin preference -->
                </div>
                <div style="margin-top:12px;display:flex;gap:10px;align-items:center;">
                    <button class="btn-submit" type="submit"><?php echo !empty($edit_hotel) ? 'Update Hotel' : 'Add Hotel'; ?></button>
                    <?php if (!empty($edit_hotel)): ?>
                        <a href="admin_hotels.php" style="display:inline-block;padding:10px 14px;border-radius:8px;background:#f1f1f1;color:#333;text-decoration:none;border:1px solid #ddd">Cancel Edit</a>
                        <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Remove image for this hotel?');">
                            <input type="hidden" name="action" value="remove_image">
                            <input type="hidden" name="hotel_id" value="<?php echo (int)$edit_hotel['id']; ?>">
                            <button type="submit" style="background:#ff9f43;color:#fff;border:none;padding:10px 12px;border-radius:8px;cursor:pointer;margin-left:6px">Remove Image</button>
                        </form>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <h2>All Hotels</h2>
        <?php if (count($hotels) > 0): ?>
            <table>
                <thead><tr><th></th><th>Name</th><th>City</th><th>Price</th><th>Rooms</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach($hotels as $h): ?>
                        <?php
                            // show uploaded image only if it exists and DB has image column; otherwise leave cell empty
                            $imgCandidate = null;
                            if ($has_image_column && !empty($h['image'])) {
                                $filePath = __DIR__ . '/images/' . $h['image'];
                                if (file_exists($filePath) && is_file($filePath)) {
                                    $imgCandidate = 'images/' . $h['image'];
                                }
                            }
                        ?>
                        <tr>
                            <td style="width:100px;padding:8px;text-align:center">
                                <?php if ($imgCandidate !== null): ?>
                                    <img src="<?php echo htmlspecialchars($imgCandidate); ?>" alt="<?php echo htmlspecialchars($h['name']); ?>" style="max-width:90px;max-height:60px;border-radius:6px;object-fit:cover;border:1px solid #eee">
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($h['name']); ?></td>
                            <td><?php echo htmlspecialchars($h['city']); ?></td>
                            <td>₹<?php echo number_format($h['price_per_night']); ?></td>
                            <td><?php echo htmlspecialchars($h['available_rooms']); ?>/<?php echo htmlspecialchars($h['total_rooms']); ?></td>
                            <td>
                                <a href="admin_hotels.php?edit_id=<?php echo $h['id']; ?>" class="btn-action" style="background:#f0ad4e;color:#fff;border-radius:5px;padding:6px 10px;text-decoration:none;margin-right:6px">✏️ Edit</a>
                                <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Delete this hotel?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="hotel_id" value="<?php echo $h['id']; ?>">
                                    <button type="submit" class="btn-delete">Delete</button>
                                </form>
                                <?php if (!empty($h['image'])): ?>
                                    <form method="POST" action="" style="display:inline;margin-left:6px;" onsubmit="return confirm('Remove image for this hotel?');">
                                        <input type="hidden" name="action" value="remove_image">
                                        <input type="hidden" name="hotel_id" value="<?php echo $h['id']; ?>">
                                        <button type="submit" style="background:#ff9f43;color:#fff;border:none;padding:6px 10px;border-radius:6px;cursor:pointer">🗑️ Img</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No hotels found.</p>
        <?php endif; ?>

    </div>
</body>
</html>