<?php

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    include "db.php"; // Database connection

    // If the `user` table is missing, show a friendly setup link instead of creating it here.
    $check_table = mysqli_query($conn, "SHOW TABLES LIKE 'user'");
    if (!$check_table || mysqli_num_rows($check_table) == 0) {
        mysqli_close($conn);
        echo "<!doctype html><html><head><meta charset=\"utf-8\"><title>Setup Required</title>"
            ."<link rel=\"stylesheet\" href=\"styles.css\">"
            ."<style>body{font-family:Arial,Helvetica,sans-serif;background:#f7f9fc;padding:40px} .box{max-width:760px;margin:40px auto;background:#fff;border-radius:8px;padding:24px;box-shadow:0 8px 30px rgba(0,0,0,0.08)} a.btn{display:inline-block;padding:10px 16px;border-radius:8px;background:#667eea;color:#fff;text-decoration:none;margin-top:12px}</style>"
            ."</head><body><div class=\"box\"><h2>⚠️ Database Setup Required</h2>"
            ."<p>The required table <code>user</code> is missing in the <code>my_db</code> database. This prevents signup from proceeding.</p>"
            ."<p>Please create the tables by running the setup script. You can either import <strong>DATABASE_SETUP.sql</strong> in phpMyAdmin or run the built-in setup script below.</p>"
            ."<p><a class=\"btn\" href=\"setup_database.php\">Run setup_database.php</a> &nbsp; <a style=\"margin-left:8px;\" href=\"DATABASE_SETUP.sql\">View SQL file</a></p>"
            ."</div></body></html>";
        exit;
    }

    // Sanitize input
    $full_name = trim($_POST['full_name']);
    $email_address = trim($_POST['email_address']);
    $phone_number = trim($_POST['phone_number']);
    $age = trim($_POST['age']);
    $gender = trim($_POST['gender']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if (empty($full_name) || empty($email_address) || empty($phone_number) || empty($age) || empty($gender) || empty($password)) {
        echo "<script>alert('सभी फील्ड भरें!');</script>";
    } elseif (strlen($password) < 6) {
        echo "<script>alert('Password कम से कम 6 characters हो!');</script>";
    } elseif ($password !== $confirm_password) {
        echo "<script>alert('Password & Confirm Password मेल नहीं खाते!');</script>";
    } elseif (!preg_match('/^[0-9]{10}$/', $phone_number)) {
        echo "<script>alert('Phone नंबर 10 digits का होना चाहिए!');</script>";
    } elseif (!filter_var($email_address, FILTER_VALIDATE_EMAIL)) {
        echo "<script>alert('Invalid Email Address!');</script>";
    } else {
        // Check if email already exists
        $check_sql = "SELECT email_address FROM user WHERE email_address = ?";
        $check_stmt = mysqli_prepare($conn, $check_sql);
        mysqli_stmt_bind_param($check_stmt, "s", $email_address);
        mysqli_stmt_execute($check_stmt);
        $result = mysqli_stmt_get_result($check_stmt);

        if (mysqli_num_rows($result) > 0) {
            echo "<script>alert('यह Email पहले से registered है!');</script>";
            mysqli_stmt_close($check_stmt);
        } else {
            mysqli_stmt_close($check_stmt);

            // Hash Password
            $hashed = password_hash($password, PASSWORD_BCRYPT);

            // Insert Query with Prepared Statement
            $sql = "INSERT INTO user (full_name, email_address, phone_number, age, gender, password) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);

            if ($stmt) {
                // Bind parameters
                mysqli_stmt_bind_param($stmt, "sssiss", $full_name, $email_address, $phone_number, $age, $gender, $hashed);

                // Execute query
                if (mysqli_stmt_execute($stmt)) {
                    echo "<script>
                            alert('Signup Successful! Please Login.');
                            window.location.href = 'login.php';
                          </script>";
                    mysqli_stmt_close($stmt);
                    exit;
                } else {
                    echo "<script>alert('Database Error: " . mysqli_stmt_error($stmt) . "');</script>";
                    mysqli_stmt_close($stmt);
                }
            } else {
                echo "<script>alert('Statement Prepare Error: " . mysqli_error($conn) . "');</script>";
            }
        }
    }
}
?>
