<?php
session_start();
require_once "db.php";

$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
    die("DB Connection Failed: " . $conn->connect_error);
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize and retrieve form data
    $title = trim($_POST['title'] ?? '');
    $owner_name = trim($_POST['owner_name'] ?? '');
    $owner_phone = trim($_POST['owner_phone'] ?? '');
    $user = trim($_POST['user'] ?? '');
    $pass = $_POST['pass'] ?? '';

    // Basic validation
    if (empty($title) || empty($owner_name) || empty($user) || empty($pass)) {
        $error = "All fields are required.";
    } else {
        // Check if the username already exists
        $stmt_check = $conn->prepare("SELECT id FROM shops WHERE username = ?");
        $stmt_check->bind_param("s", $user);
        $stmt_check->execute();
        $result = $stmt_check->get_result();

        if ($result->num_rows > 0) {
            $error = "Username already taken. Please choose another one.";
        } else {
            // Hash the password for security
            $hashed_password = password_hash($pass, PASSWORD_DEFAULT);

            // Prepare an insert statement
            $stmt_insert = $conn->prepare(
                "INSERT INTO shops (title, owner_name, owner_phone, username, password, plan_id, sub_end, sub_start)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $plan_id = 3;
            $sub_end = date('Y-m-d H:i:s', strtotime('+30 days'));
            $sub_start = date('Y-m-d H:i:s');

            $stmt_insert->bind_param(
                "sssssiss", 
                $title, 
                $owner_name, 
                $owner_phone, 
                $user, 
                $hashed_password, 
                $plan_id, 
                $sub_end, 
                $sub_start
            );

            if ($stmt_insert->execute()) {
                $success = "Shop registered successfully! You can now log in.";
            } else {
                $error = "An error occurred. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>إنشاء حساب جديد</title>
<style>
    /* Using the same styles as the login page for consistency */
    * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
    body { display: flex; justify-content: center; align-items: center; min-height: 100vh; background: #f2f2f5; direction: rtl; padding: 20px 0; }
    .register-card { background: #fff; padding: 30px 25px; border-radius: 20px; box-shadow: 0 8px 20px rgba(0,0,0,0.1); width: 100%; max-width: 400px; text-align: right; }
    h3 { margin-bottom: 25px; font-weight: 600; color: #111; text-align: center; }
    input[type="text"], input[type="password"], input[type="tel"] { width: 100%; padding: 12px 15px; margin: 8px 0 15px 0; border: 1px solid #ccc; border-radius: 12px; font-size: 16px; transition: all 0.2s; text-align: right; }
    input:focus { border-color: #007aff; outline: none; box-shadow: 0 0 0 2px rgba(0, 122, 255, 0.2); }
    button { width: 100%; padding: 14px; background: #007aff; border: none; border-radius: 12px; color: #fff; font-size: 16px; font-weight: 600; cursor: pointer; transition: background 0.2s; }
    button:hover { background: #005bb5; }
    p.error { color: #ff3b30; font-size: 14px; margin-top: 15px; text-align: center; }
    p.success { color: #34c759; font-size: 14px; margin-top: 15px; text-align: center; }
    a { color: #007aff; text-decoration: none; display: block; text-align: center; margin-top: 20px; }
</style>
</head>
<body>

<div class="register-card">
    <h3>إنشاء حساب متجر جديد</h3>
    <form method="post">
        <input type="text" name="title" placeholder="اسم المتجر" required>
        <input type="text" name="owner_name" placeholder="اسم المالك" required>
        <input type="tel" name="owner_phone" placeholder="رقم هاتف المالك">
        <input type="text" name="user" placeholder="اسم المستخدم لتسجيل الدخول" required>
        <input type="password" name="pass" placeholder="كلمة المرور" required>
        <button type="submit">إنشاء الحساب</button>
    </form>
    <?php if(!empty($error)) echo "<p class='error'>$error</p>"; ?>
    <?php if(!empty($success)) echo "<p class='success'>$success</p>"; ?>
    <a href="login.php">لديك حساب بالفعل؟ تسجيل الدخول</a>
</div>

</body>
</html>
