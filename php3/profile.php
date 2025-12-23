<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

$host = "localhost";
$user = "root";
$pass = "";
$db = "my_db";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Fetch user data from session
$user_name = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'User';
$user_email = isset($_SESSION['email']) ? $_SESSION['email'] : 'email@example.com';
$user_phone = isset($_SESSION['phone']) ? $_SESSION['phone'] : '9999999999';

$message = "";
$message_type = "";

// Compute user statistics: total bookings, total amount spent, average rating
$totalBookings = 0;
$amountSpent = 0.00;
$avgRating = 0.0;

// Determine identifiers from session
$sess_name = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null; // stored as full_name in login
$sess_email = isset($_SESSION['email']) ? $_SESSION['email'] : null;
$sess_phone = isset($_SESSION['phone']) ? $_SESSION['phone'] : null;

if ($sess_email || $sess_phone || $sess_name) {
    // Total bookings and amount spent (bookings table may have user_name, email or phone)
    $where_parts = [];
    if ($sess_email) $where_parts[] = "email = '" . mysqli_real_escape_string($conn, $sess_email) . "'";
    if ($sess_phone) $where_parts[] = "phone = '" . mysqli_real_escape_string($conn, $sess_phone) . "'";
    if ($sess_name) $where_parts[] = "user_name = '" . mysqli_real_escape_string($conn, $sess_name) . "'";
    $where_sql = count($where_parts) ? '(' . implode(' OR ', $where_parts) . ')' : '0';

    // Count bookings
    $q1 = "SELECT COUNT(*) AS cnt, COALESCE(SUM(amount),0) AS total_amount FROM bookings WHERE " . $where_sql;
    $r1 = @mysqli_query($conn, $q1);
    if ($r1) {
        $row1 = mysqli_fetch_assoc($r1);
        $totalBookings = (int)($row1['cnt'] ?? 0);
        $amountSpent = (float)($row1['total_amount'] ?? 0.0);
    }

        // Prefer numeric uid stored in session (set at login). If not available, try to lookup by full name.
        $numeric_user_id = isset($_SESSION['uid']) && $_SESSION['uid'] ? (int)$_SESSION['uid'] : null;
        if (!$numeric_user_id && $sess_name) {
            $q2 = "SELECT id FROM user WHERE full_name = '" . mysqli_real_escape_string($conn, $sess_name) . "' LIMIT 1";
            $r2 = @mysqli_query($conn, $q2);
            if ($r2 && mysqli_num_rows($r2) > 0) {
                $tmp = mysqli_fetch_assoc($r2);
                $numeric_user_id = (int)$tmp['id'];
            }
        }

        if ($numeric_user_id) {
            $q3 = "SELECT COALESCE(AVG(rating),0) AS avg_rating FROM reviews WHERE user_id = " . (int)$numeric_user_id;
            $r3 = @mysqli_query($conn, $q3);
            if ($r3) {
                $row3 = mysqli_fetch_assoc($r3);
                $avgRating = (float)($row3['avg_rating'] ?? 0.0);
            }
        }
}

// Handle profile update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $new_email = mysqli_real_escape_string($conn, $_POST['email']);
    $new_phone = mysqli_real_escape_string($conn, $_POST['phone']);
    
    // Update in database
    $query = "UPDATE user SET email_address = '$new_email', phone_number = '$new_phone' WHERE full_name = '" . mysqli_real_escape_string($conn, $user_name) . "'";
    
    if (mysqli_query($conn, $query)) {
        // Update session
        $_SESSION['email'] = $new_email;
        $_SESSION['phone'] = $new_phone;
        $user_email = $new_email;
        $user_phone = $new_phone;
        $message = "✅ Profile updated successfully!";
        $message_type = "success";
    } else {
        $message = "❌ Error updating profile: " . mysqli_error($conn);
        $message_type = "error";
    }
}

// Handle password change
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    $old_password = mysqli_real_escape_string($conn, $_POST['old_password']);
    $new_password = mysqli_real_escape_string($conn, $_POST['new_password']);
    $confirm_password = mysqli_real_escape_string($conn, $_POST['confirm_password']);
    
    // Verify old password
    $query = "SELECT password FROM user WHERE full_name = '" . mysqli_real_escape_string($conn, $user_name) . "'";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    
    if ($row && $row['password'] === $old_password) {
        if ($new_password === $confirm_password) {
            $query = "UPDATE user SET password = '$new_password' WHERE full_name = '" . mysqli_real_escape_string($conn, $user_name) . "'";
            if (mysqli_query($conn, $query)) {
                $message = "✅ Password changed successfully!";
                $message_type = "success";
            } else {
                $message = "❌ Error changing password";
                $message_type = "error";
            }
        } else {
            $message = "❌ New passwords do not match!";
            $message_type = "error";
        }
    } else {
        $message = "❌ Old password is incorrect!";
        $message_type = "error";
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - SkyWings</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* keep small link styles consistent with index.html */
        .flights-link, .logout-link {
            text-decoration: none;
            color: inherit;
        }

        /* keep layout container but rely on global font/color from styles.css */
        .container {
            max-width: 900px;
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

        .message {
            padding: 15px 20px;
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

        .profile-section {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-left: 5px solid #667eea;
        }

        .profile-section h2 {
            color: #667eea;
            margin-bottom: 20px;
            font-size: 1.3em;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .profile-avatar {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 30px;
            border-bottom: 2px solid #eee;
        }

        .avatar-circle {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 48px;
        }

        .avatar-name {
            font-size: 20px;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }

        .avatar-member {
            font-size: 14px;
            color: #999;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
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

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-row .form-group {
            margin-bottom: 0;
        }

        .btn-save {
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

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .info-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
        }

        .info-label {
            font-weight: 600;
            color: #667eea;
            font-size: 12px;
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 16px;
            color: #333;
            word-break: break-all;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin: 20px 0;
        }

        .stat-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }

        .stat-number {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 12px;
            opacity: 0.9;
        }

        .danger-zone {
            background: #fff5f5;
            border: 2px solid #ff4d4d;
            border-radius: 8px;
            padding: 20px;
            margin-top: 30px;
        }

        .danger-zone h3 {
            color: #ff4d4d;
            margin-bottom: 15px;
        }

        .btn-logout {
            background: #ff4d4d;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }

        .btn-logout:hover {
            background: #ff2020;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>👤 My Profile</h1>
            <a href="index.html" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Home</a>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Profile Overview -->
        <div class="profile-section">
            <div class="profile-avatar">
                <div class="avatar-circle">👤</div>
                <div class="avatar-name"><?php echo htmlspecialchars($user_name); ?></div>
                <div class="avatar-member">SkyWings Member</div>
            </div>

            <div class="stats-grid">
                    <div class="stat-box">
                        <div class="stat-number"><?php echo (int)$totalBookings; ?></div>
                        <div class="stat-label">Total Bookings</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number">₹<?php echo number_format((float)$amountSpent, 2); ?></div>
                        <div class="stat-label">Amount Spent</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number"><?php echo $avgRating ? round($avgRating,1) : '0.0'; ?></div>
                        <div class="stat-label">Avg Rating</div>
                    </div>
                </div>
        </div>

        <!-- Personal Information -->
        <div class="profile-section">
            <h2><i class="fas fa-user-circle"></i> Personal Information</h2>
            
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Full Name</div>
                    <div class="info-value"><?php echo htmlspecialchars($user_name); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Email Address</div>
                    <div class="info-value"><?php echo htmlspecialchars($user_email); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Phone Number</div>
                    <div class="info-value"><?php echo htmlspecialchars($user_phone); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Member Since</div>
                    <div class="info-value">November 2025</div>
                </div>
            </div>
        </div>

        <!-- Edit Profile -->
        <div class="profile-section">
            <h2><i class="fas fa-edit"></i> Edit Profile</h2>
            
            <form method="POST">
                <input type="hidden" name="update_profile" value="1">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user_email); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user_phone); ?>" required>
                    </div>
                </div>
                
                <button type="submit" class="btn-save"><i class="fas fa-save"></i> Save Changes</button>
            </form>
        </div>

        <!-- Change Password -->
        <div class="profile-section">
            <h2><i class="fas fa-lock"></i> Change Password</h2>
            
            <form method="POST">
                <input type="hidden" name="change_password" value="1">
                
                <div class="form-group">
                    <label for="old_password">Current Password</label>
                    <input type="password" id="old_password" name="old_password" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                </div>
                
                <button type="submit" class="btn-save"><i class="fas fa-key"></i> Change Password</button>
            </form>
        </div>

        <!-- Danger Zone -->
        <div class="danger-zone">
            <h3><i class="fas fa-exclamation-triangle"></i> Danger Zone</h3>
            <p style="margin-bottom: 15px; color: #666;">Once you log out, you'll need to log in again to access your account.</p>
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
</body>
</html>
