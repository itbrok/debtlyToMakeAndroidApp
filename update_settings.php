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

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid input.']);
    exit;
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $action = $data['action'];

    if ($action === 'update_profile') {
        $owner_name = $data['owner_name'];
        $owner_phone = $data['owner_phone'];
        $stmt = $pdo->prepare("UPDATE shops SET owner_name = :owner_name, owner_phone = :owner_phone WHERE id = :shop_id");
        $stmt->execute(['owner_name' => $owner_name, 'owner_phone' => $owner_phone, 'shop_id' => $shop_id]);
        echo json_encode(['success' => true]);

    } elseif ($action === 'change_password') {
        $current_password = $data['current_password'];
        $new_password = $data['new_password'];

        $stmt = $pdo->prepare("SELECT password FROM shops WHERE id = :shop_id");
        $stmt->execute(['shop_id' => $shop_id]);
        $shop = $stmt->fetch(PDO::FETCH_ASSOC);

        if (password_verify($current_password, $shop['password'])) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt_update = $pdo->prepare("UPDATE shops SET password = :password WHERE id = :shop_id");
            $stmt_update->execute(['password' => $hashed_password, 'shop_id' => $shop_id]);
            echo json_encode(['success' => true]);
        } else {
            http_response_code(401);
            echo json_encode(['error' => 'Incorrect current password.']);
        }

    } elseif ($action === 'update_shop') {
        $title = $data['title'];
        $stmt = $pdo->prepare("UPDATE shops SET title = :title WHERE id = :shop_id");
        $stmt->execute(['title' => $title, 'shop_id' => $shop_id]);
        echo json_encode(['success' => true]);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
