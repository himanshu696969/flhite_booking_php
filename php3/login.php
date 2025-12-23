<?php
session_start();

// Database connection
$host = "localhost";
$user = "root";
$pass = "";
$db = "my_db";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    header("Location: index.html");
    exit();
}

// If the required `user` table doesn't exist, show a helpful message instead of throwing a fatal error
$check_table = mysqli_query($conn, "SHOW TABLES LIKE 'user'");
if (!$check_table || mysqli_num_rows($check_table) == 0) {
    // Close the connection and show a friendly HTML page guiding the user to run setup
    mysqli_close($conn);
    echo "<!doctype html><html><head><meta charset=\"utf-8\"><title>Setup Required</title>"
        ."<link rel=\"stylesheet\" href=\"styles.css\">"
        ."<style>body{font-family:Arial,Helvetica,sans-serif;background:#f7f9fc;padding:40px} .box{max-width:760px;margin:40px auto;background:#fff;border-radius:8px;padding:24px;box-shadow:0 8px 30px rgba(0,0,0,0.08)} a.btn{display:inline-block;padding:10px 16px;border-radius:8px;background:#667eea;color:#fff;text-decoration:none;margin-top:12px}</style>"
        ."</head><body><div class=\"box\"><h2>⚠️ Database Setup Required</h2>"
        ."<p>The required table <code>user</code> is missing in the <code>my_db</code> database. This causes the login page to fail.</p>"
        ."<p>Please create the tables by running the setup script. You can either import <strong>DATABASE_SETUP.sql</strong> in phpMyAdmin or run the built-in setup script below.</p>"
        ."<p><a class=\"btn\" href=\"setup_database.php\">Run setup_database.php</a> &nbsp; <a style=\"margin-left:8px;\" href=\"DATABASE_SETUP.sql\">View SQL file</a></p>"
        ."</div></body></html>";
    exit();
}

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    // Query to check if user exists using email_address column
    $query = "SELECT * FROM user WHERE email_address = '$email'";
    $result = mysqli_query($conn, $query);

    if (!$result) {
        // Table doesn't exist or query error - redirect to index
        header("Location: index.html");
        exit();
    }

    if (mysqli_num_rows($result) > 0) {
        $userData = mysqli_fetch_assoc($result);
        
        // Verify password - trim whitespace and compare
        $dbPassword = trim($userData['password']);
        $inputPassword = trim($password);
        
        if ($inputPassword === $dbPassword || password_verify($inputPassword, $dbPassword)) {
            // Keep legacy `user_id` (full name) for backwards compatibility,
            // and also store a numeric `uid` for reliable joins/queries.
            $_SESSION['user_id'] = $userData['full_name'];
            $_SESSION['uid'] = isset($userData['id']) ? (int)$userData['id'] : null;
            $_SESSION['phone'] = $userData['phone_number'];
            $_SESSION['email'] = $userData['email_address'];

            // After successful login, send user to their profile page
            header("Location: profile.php");
            exit();
        } else {
            $error = "Invalid password!";
        }
    } else {
        $error = "User not found!";
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login - SkyWings</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            height: 100vh;
            background: linear-gradient(135deg, #4e54c8, #8f94fb);
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-container {
            width: 380px;
            padding: 40px 35px;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(12px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.25);
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.25);
        }

        h1 {
            color: #fff;
            font-size: 28px;
            margin-bottom: 10px;
        }

        p {
            color: #eaeaea;
            margin-bottom: 25px;
            font-size: 14px;
        }

        .input-group {
            text-align: left;
            margin-bottom: 18px;
        }

        .input-group label {
            color: #f2f2f2;
            font-size: 14px;
            font-weight: 500;
        }

        .input-group input {
            width: 100%;
            padding: 12px 14px;
            margin-top: 6px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.4);
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
            font-size: 15px;
            outline: none;
            transition: 0.3s;
        }

        .input-group input::placeholder {
            color: rgba(255, 255, 255, 0.7);
        }

        .btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            font-size: 16px;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.3s;
            font-weight: 600;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }

        .error-msg {
            background: rgba(255, 69, 69, 0.2);
            color: #ff6b6b;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 13px;
            border: 1px solid rgba(255, 69, 69, 0.4);
            word-wrap: break-word;
        }

        .success-msg {
            background: rgba(76, 175, 80, 0.2);
            color: #4caf50;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 13px;
            border: 1px solid rgba(76, 175, 80, 0.4);
        }

        .footer-text {
            margin-top: 18px;
            color: #fff;
            font-size: 14px;
        }

        .footer-text a {
            color: #fff;
            font-weight: bold;
            text-decoration: underline;
        }
    </style>
</head>

<body>

    <div class="login-container">

        <h1>Welcome Back ✈️</h1>
        <p>Login to continue your journey</p>

        <?php if (isset($error)): ?>
            <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (isset($success)): ?>
            <div class="success-msg"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <div class="input-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="Enter Email Address" required />
            </div>

            <div class="input-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Enter Password" required />
            </div>

            <button type="submit" class="btn">Login</button>
        </form>

        <p class="footer-text">
            Don't have an account? <a href="sign.html">Sign Up</a>
        </p>

    </div>

</body>
</html>
