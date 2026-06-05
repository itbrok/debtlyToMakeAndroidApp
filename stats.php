<?php
header('Content-Type: application/json; charset=utf-8');
require_once "check.php";
require_once "db.php";

// Ensure the user is logged in and the shop_id is available in the session
if (!isset($_SESSION['shop_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized access.']);
    exit;
}
$shop_id = $_SESSION['shop_id'];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Get total number of clients
    $stmt_clients = $pdo->prepare("SELECT COUNT(*) AS total_clients FROM clients WHERE shop_id = :shop_id");
    $stmt_clients->bindParam(':shop_id', $shop_id, PDO::PARAM_INT);
    $stmt_clients->execute();
    $total_clients = $stmt_clients->fetch(PDO::FETCH_ASSOC)['total_clients'];

    // 2. Get total outstanding debt
    $stmt_debt = $pdo->prepare("SELECT SUM(amount) AS total_debt FROM records WHERE shop_id = :shop_id");
    $stmt_debt->bindParam(':shop_id', $shop_id, PDO::PARAM_INT);
    $stmt_debt->execute();
    $total_debt = $stmt_debt->fetch(PDO::FETCH_ASSOC)['total_debt'] ?? 0;

    // 3. Get the client with the highest debt
    $stmt_top_client = $pdo->prepare("
        SELECT c.name, SUM(r.amount) AS debt
        FROM records r
        JOIN clients c ON r.client_id = c.id
        WHERE r.shop_id = :shop_id
        GROUP BY c.name
        ORDER BY debt DESC
        LIMIT 1
    ");
    $stmt_top_client->bindParam(':shop_id', $shop_id, PDO::PARAM_INT);
    $stmt_top_client->execute();
    $top_client = $stmt_top_client->fetch(PDO::FETCH_ASSOC);
    if (!$top_client) {
        $top_client = ['name' => 'N/A', 'debt' => 0];
    }

    // Prepare the response
    $stats = [
        'total_clients' => $total_clients,
        'total_debt' => (int)$total_debt,
        'top_client' => [
            'name' => $top_client['name'],
            'debt' => (int)$top_client['debt']
        ]
    ];

    echo json_encode($stats);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
