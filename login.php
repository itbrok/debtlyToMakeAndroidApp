<?php
session_start();
require_once "db.php";

$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
    die("DB Connection Failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = $_POST['user'] ?? '';
    $pass = $_POST['pass'] ?? '';
    $remember = isset($_POST['remember']);

    // Prepare a statement to prevent SQL injection
    $stmt = $conn->prepare("SELECT id, title, password FROM shops WHERE username = ?");
    $stmt->bind_param("s", $user);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $shop = $result->fetch_assoc();

        // Verify the hashed password
        if (password_verify($pass, $shop['password'])) {
            // Set session variables upon successful login
            $_SESSION['logged_in'] = true;
            $_SESSION['shop_id'] = $shop['id'];
            $_SESSION['title'] = $shop['title'];
            $_SESSION['username'] = $user;

            // Handle "Remember Me" functionality
            if ($remember) {
                $token = bin2hex(random_bytes(32));
                $expires = date("Y-m-d H:i:s", time() + 60 * 60 * 24 * 30 * 12 * 10);

                // Store the remember token in the database
                $stmt_token = $conn->prepare("INSERT INTO remember_tokens (user, token, expires_at) VALUES (?, ?, ?)");
                $stmt_token->bind_param("sss", $user, $token, $expires);
                $stmt_token->execute();

                // Set the cookie
                setcookie("rememberme", $token, time() + 60 * 60 * 24 * 30, "/", "", false, true);
            }

            echo "<script>console.log('login')</script>";
            exit;
        } else {
            $error = "Wrong username or password";
        }
    } else {
        $error = "Wrong username or password";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>تسجيل الدخول</title>
<style>
    /* Reset & basic */
    * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
    body { display: flex; justify-content: center; align-items: center; min-height: 100vh; background: #f2f2f5; direction: rtl; }


/* Card container */
.login-card {
    background: #fff;
    padding: 30px 25px;
    border-radius: 20px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    width: 100%;
    max-width: 350px;
    text-align: right;
}

h3 { margin-bottom: 25px; font-weight: 600; color: #111; text-align: center; }

/* Inputs */
input[type="text"], input[type="password"] {
    width: 100%;
    padding: 12px 15px;
    margin: 8px 0 15px 0;
    border: 1px solid #ccc;
    border-radius: 12px;
    font-size: 16px;
    transition: all 0.2s;
    text-align: right;
}

input[type="text"]:focus, input[type="password"]:focus {
    border-color: #007aff;
    outline: none;
    box-shadow: 0 0 0 2px rgba(0, 122, 255, 0.2);
}

/* Checkbox */
label {
    display: flex;
    align-items: center;
    font-size: 14px;
    color: #555;
    margin-bottom: 20px;
    cursor: pointer;
}

input[type="checkbox"] { margin-left: 8px; accent-color: #007aff; }

/* Button */
button {
    width: 100%;
    padding: 14px;
    background: #007aff;
    border: none;
    border-radius: 12px;
    color: #fff;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.2s;
}

button:hover { background: #005bb5; }

/* Error */
p { color: #ff3b30; font-size: 14px; margin-top: 15px; text-align: right; }


</style>
</head>
<body>

<div class="login-card">
    <h3>تسجيل الدخول</h3>
    <form method="post">
        <input type="text" name="user" placeholder="اسم المستخدم" required>
        <input type="password" name="pass" placeholder="كلمة المرور" required>
        <input type="hidden" name="remember" value="on">
        </p>
        <button type="submit">تسجيل الدخول</button>
    </form>
    <?php if(isset($error)) echo "<p>$error</p>"; ?>
</div>

</body>
</html>
