<?php
require_once "db.php";
require_once "check.php";

// Ensure the user is logged in and the shop_id is available in the session
if (!isset($_SESSION['shop_id'])) {
    die("Unauthorized access.");
}
$shop_id = $_SESSION['shop_id'];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if (isset($_POST['clientId']) && !empty($_POST['clientId'])) {
        $clientId = $_POST['clientId'];

        // Modified SQL to ensure the client belongs to the logged-in shop
        $sql = "DELETE FROM clients WHERE id = :clientId AND shop_id = :shop_id";

        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':clientId', $clientId, PDO::PARAM_INT);
        $stmt->bindParam(':shop_id', $shop_id, PDO::PARAM_INT);

        if ($stmt->execute()) {
            // Check if any row was actually deleted
            if ($stmt->rowCount() > 0) {
                echo "تم حذف الزبون بنجاح."; // Success message
            } else {
                echo "فشل حذف الزبون، قد لا يكون لديك الصلاحية أو أن الزبون غير موجود."; // Failure, likely due to wrong shop
            }
        } else {
            echo "فشل حذف الزبون."; // General failure message
        }
    } else {
        echo "يرجى تقديم البيانات الكاملة."; // Incomplete data
    }
} catch (PDOException $e) {
    echo "خطأ: " . $e->getMessage(); // DB error
}
