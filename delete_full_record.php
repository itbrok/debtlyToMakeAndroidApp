<?php
require_once "db.php";
require_once "check.php";

// Ensure the user is logged in and the shop_id is available in the session
if (!isset($_SESSION['shop_id'])) {
    die("Unauthorized access.");
}
$shop_id = $_SESSION['shop_id'];

// Check if the client ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Client ID is required.");
}
$client_id = $_GET['id'];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Prepare a statement to delete records for the given client AND shop
    $stmt = $pdo->prepare("DELETE FROM records WHERE client_id = :client_id AND shop_id = :shop_id");

    // Bind the parameters
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
    $stmt->bindParam(':shop_id', $shop_id, PDO::PARAM_INT);

    // Execute the statement
    $stmt->execute();

    // Provide feedback on the operation
    if ($stmt->rowCount() > 0) {
        echo "All records for the client have been deleted successfully.";
    } else {
        echo "No records found to delete for this client, or you do not have permission.";
    }

} catch (PDOException $e) {
    // Handle database errors
    echo "Error: " . $e->getMessage();
}
