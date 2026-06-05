<?php
// Allow from any origin
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=utf-8");

// Allow specific HTTP methods
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");

// Allow specific headers, including 'Priority'
header("Access-Control-Allow-Headers: Content-Type, Authorization, Priority");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204); // No Content
    exit;
}

// Include session check and DB credentials
require_once __DIR__ . '/check.php';  // Handles session/login
require_once __DIR__ . '/db.php';     // Defines $host, $dbname, $username, $password

// Ensure the user is logged in and the shop_id is available in the session
if (!isset($_SESSION['shop_id'])) {
    http_response_code(401);
    die(json_encode(['error' => 'Unauthorized access.']));
}
$shop_id = $_SESSION['shop_id'];

try {
    // Connect using PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Fetch clients with debt sum for the specific shop
    $stmt = $pdo->prepare("
        SELECT
            c.id AS uid,
            c.name,
            c.phone,
            (SELECT SUM(r.amount) FROM records r WHERE r.client_id = c.id AND r.shop_id = :shop_id_sum) AS debt
        FROM clients c
        WHERE c.shop_id = :shop_id_main
    ");
    $stmt->bindParam(':shop_id_sum', $shop_id, PDO::PARAM_INT);
    $stmt->bindParam(':shop_id_main', $shop_id, PDO::PARAM_INT);
    $stmt->execute();
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['clients' => $clients], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Connection failed: ' . $e->getMessage()]);
}
