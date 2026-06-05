<?php
header('Content-Type: application/json; charset=utf-8');
require_once "check.php";
require_once "db.php";

if (!isset($_SESSION['shop_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized access.']);
    exit;
}
$shop_id = $_SESSION['shop_id'];
$session_username = $_SESSION['username']; // Use a different variable name to avoid conflict

try {
    // Use the correct database credentials from db.php
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Fetch shop and owner data
    $stmt_shop = $pdo->prepare("SELECT title, owner_name, owner_phone FROM shops WHERE id = :shop_id");
    $stmt_shop->bindParam(':shop_id', $shop_id, PDO::PARAM_INT);
    $stmt_shop->execute();
    $shop_data = $stmt_shop->fetch(PDO::FETCH_ASSOC);

    // Fetch active sessions
    $stmt_sessions = $pdo->prepare("SELECT token, expires_at FROM remember_tokens WHERE user = :username");
    $stmt_sessions->bindParam(':username', $session_username, PDO::PARAM_STR);
    $stmt_sessions->execute();
    $sessions = $stmt_sessions->fetchAll(PDO::FETCH_ASSOC);

    $response = [
        'shop_data' => $shop_data,
        'sessions' => $sessions
    ];

    echo json_encode($response);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
