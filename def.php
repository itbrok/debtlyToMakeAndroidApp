<?php
ob_start();

// Start the session if it's not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$backUpSecurityKey = 'GHAITH_SILLA_LOVE_FOR_EVER_MALAK'; // Must be 32 chars for AES-256
define('CURRENT_APP_VERSION', "1.5");

// The Telegram bot token remains a global, hardcoded value.
$token = "7630918326:AAHYcQz9_39mpy2XRoGhee-zgyEI3JZA8ks";
define('API_KEY', $token);
define('TELEGRAM_CHANNEL_ID', '-1003359791679'); // Dedicated channel for backups

// Tenant-specific settings are now loaded from the session after a successful login.
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    $title = $_SESSION['title'];
} else {
    // Default values for pages that might be accessed without being logged in (like the login page itself)
    $title = "Debt Management System"; // A generic title
}

/**
 * Sends a request to the Telegram Bot API.
 *
 * @param string $method The API method to call.
 * @param array $datas The data to send with the request.
 * @return mixed The decoded JSON response from the API.
 */
function bot($method, $datas = [])
{
    $url = "https://api.telegram.org/bot" . API_KEY . "/" . $method;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $datas);
    $res = curl_exec($ch);

    if (curl_error($ch)) {
        // In a production environment, you might want to log this error instead of dumping it.
        error_log("cURL Error: " . curl_error($ch));
        curl_close($ch);
        return null;
    }

    curl_close($ch);
    return json_decode($res);
}

function get_plan_details($plan_id){
    global $username;
    global $password;
    global $host;
    global $dbname;
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt_clients = $pdo->prepare("SELECT * FROM plans WHERE id = :id");
    $stmt_clients->bindParam(':id', $plan_id, PDO::PARAM_INT);
    $stmt_clients->execute();
    return $stmt_clients->fetch(PDO::FETCH_ASSOC);
}