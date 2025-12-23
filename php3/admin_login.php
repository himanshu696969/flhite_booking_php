<?php
session_start();

// Admin credentials
$admin_username = "admin";
$admin_password = "admin123";

$error = "";
$success = "";

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = isset($_POST['username']) ? trim($_POST['username']) : "";
    $password = isset($_POST['password']) ? trim($_POST['password']) : "";

    // Verify credentials
    if ($username === $admin_username && $password === $admin_password) {
        // Set session variables
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username;
        $_SESSION['admin_login_time'] = time();

        // Redirect to admin panel
        header("Location: admin_flights.php");
        exit();
    } else {
        $error = "Invalid username or password!";
    }
}

// Check if already logged in
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: admin_flights.php");
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin Login - SkyWings</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            height: 100vh;
            background: linear-gradient(135deg, #1a1a2e, #16213e);
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-container {
            width: 400px;
            padding: 50px 40px;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(12px);
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .admin-badge {
            display: inline-block;
            background: linear-gradient(135deg, #f17105, #ffa500);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 15px;
            letter-spacing: 1px;
        }

        h1 {
            color: #fff;
            font-size: 32px;
            margin-bottom: 10px;
            font-weight: 700;
        }

        .subtitle {
            color: #aaa;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .input-group {
            text-align: left;
            margin-bottom: 20px;
        }

        .input-group label {
            color: #ddd;
            font-size: 14px;
            font-weight: 600;
            display: block;
            margin-bottom: 8px;
        }

        .input-group input {
            width: 100%;
            padding: 13px 15px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            font-size: 15px;
            outline: none;
            transition: 0.3s;
        }

        .input-group input::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }

        .input-group input:focus {
            border-color: #f17105;
            background: rgba(255, 255, 255, 0.15);
            box-shadow: 0 0 10px rgba(241, 113, 5, 0.3);
        }

        .btn {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, #f17105, #ffa500);
            color: white;
            border: none;
            font-size: 16px;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.3s;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(241, 113, 5, 0.4);
        }

        .btn:active {
            transform: translateY(0);
        }

        .error-msg {
            background: rgba(255, 69, 69, 0.2);
            color: #ff6b6b;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            border: none;
            word-wrap: break-word;
        }

        .success-msg {
            background: rgba(76, 175, 80, 0.2);
            color: #4caf50;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            border: none;
        }

        .footer-text {
            margin-top: 25px;
            color: #aaa;
            font-size: 13px;
        }

        .footer-text a {
            color: #f17105;
            font-weight: 600;
            text-decoration: none;
            transition: 0.3s;
        }

        .footer-text a:hover {
            color: #ffa500;
            text-decoration: underline;
        }

        .icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
    </style>
</head>

<body>

    <div class="login-container">

        <div class="admin-badge">🔐 ADMIN ACCESS</div>
        <div class="icon">👨‍💼</div>
        <h1>Admin Panel</h1>
        <p class="subtitle">Enter your credentials to continue</p>

        <?php if (!empty($error)): ?>
            <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="success-msg"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST" action="admin_login.php">

            <div class="input-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="Enter Username" required autofocus />
            </div>

            <div class="input-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Enter Password" required />
            </div>

            <button type="submit" class="btn">Login to Admin Panel</button>
        </form>

        <p class="footer-text">
            <a href="index.html">← Back to Home</a>
        </p>

    </div>

</body>
</html>
