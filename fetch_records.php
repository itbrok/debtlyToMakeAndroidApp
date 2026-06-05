<?php
require_once "db.php";
require_once "check.php";

// Ensure the user is logged in and the shop_id is available in the session
if (!isset($_SESSION['shop_id'])) {
    die(json_encode(['error' => 'Unauthorized access.']));
}
$shop_id = $_SESSION['shop_id'];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $output = ['records' => [], 'total' => 0];

    if (isset($_POST['id']) || isset($_GET['id'])) {
        $clientId = @$_POST['id'] ?: @$_GET['id'];

        // Modified SQL to fetch records for the specific client AND shop
        $stmt = $pdo->prepare("SELECT * FROM records WHERE client_id = :client_id AND shop_id = :shop_id ORDER BY date DESC");
        $stmt->bindParam(':client_id', $clientId, PDO::PARAM_INT);
        $stmt->bindParam(':shop_id', $shop_id, PDO::PARAM_INT);
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($results) {
            foreach ($results as $row) {
                if ($row['amount'] < 0 && empty($row['note'])) {
                    $row['note'] = "واصل";
                }
                $output["records"][] = ["id" => $row['id'], "number" => $row['amount'], "note" => $row['note'], "date" => $row['date']];
                $output["total"] += $row['amount'];
            }
        } else {
            // No records found for this client and shop
            $output["records"][] = ["id"=>0,"number" => "لا يوجد", "note" => "", "date" => ""];
        }
    } else {
        $output['error'] = 'Client ID not provided.';
    }

    echo json_encode($output);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Connection failed: ' . $e->getMessage()]);
}
