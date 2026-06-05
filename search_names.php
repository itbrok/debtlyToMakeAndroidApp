<?php
require_once "db.php";
require_once "check.php";

// Ensure the user is logged in and the shop_id is available in the session
if (!isset($_SESSION['shop_id'])) {
    http_response_code(401);
    die(json_encode(['error' => 'Unauthorized access.']));
}
$shop_id = $_SESSION['shop_id'];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // === 1) Fetch a single client by ID for the logged-in shop ===
    if (isset($_POST['uidOnly'])) {
        $uid = intval($_POST['uidOnly']);
        $stmt = $pdo->prepare("SELECT id AS uid, name, phone FROM clients WHERE id = :uid AND shop_id = :shop_id LIMIT 1");
        $stmt->bindParam(':uid', $uid, PDO::PARAM_INT);
        $stmt->bindParam(':shop_id', $shop_id, PDO::PARAM_INT);
        $stmt->execute();
        $client = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($client) {
            echo json_encode(['names' => [$client]]);
        } else {
            echo json_encode(['names' => []]);
        }
        exit;
    }

    // === 2) Normal search for clients within the logged-in shop ===
    if (isset($_POST['query'])) {
        $search = $_POST['query'];
        $likeVal = "%" . str_replace(" ", "%", $search) . "%";

        $stmt = $pdo->prepare("SELECT id AS uid, name, phone FROM clients WHERE name LIKE :search AND shop_id = :shop_id ORDER BY name ASC");
        $stmt->bindParam(':search', $likeVal, PDO::PARAM_STR);
        $stmt->bindParam(':shop_id', $shop_id, PDO::PARAM_INT);
        $stmt->execute();
        $names = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['names' => $names]);
        exit;
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
