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

    // Validate input
    if (
        isset($_POST['clientId']) &&
        isset($_POST['newName']) &&
        isset($_POST['newPhone']) &&
        !empty($_POST['clientId']) &&
        !empty($_POST['newName'])
    ) {
        $clientId = $_POST['clientId'];

        // Normalize Arabic characters
        $newName = trim(str_replace(["ؤ", "أ", "ة", "ئ"], ["و", "ا", "ه", "ى"], $_POST['newName']));

        // Phone may be empty, so just trim it
        $newPhone = trim($_POST['newPhone']);

        // Update both name + phone
        $sql = "UPDATE clients 
                SET name = :newName, phone = :newPhone 
                WHERE id = :clientId AND shop_id = :shop_id";

        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':newName', $newName, PDO::PARAM_STR);
        $stmt->bindParam(':newPhone', $newPhone, PDO::PARAM_STR);
        $stmt->bindParam(':clientId', $clientId, PDO::PARAM_INT);
        $stmt->bindParam(':shop_id', $shop_id, PDO::PARAM_INT);

        if ($stmt->execute()) {
            if ($stmt->rowCount() > 0) {
                echo "تم تعديل بيانات الزبون بنجاح.";
            } else {
                echo "فشل تعديل البيانات، قد لا يكون لديك الصلاحية أو أن الزبون غير موجود.";
            }
        } else {
            echo "فشل تعديل بيانات الزبون.";
        }
    } else {
        echo "يرجى تقديم البيانات الكاملة.";
    }
} catch (PDOException $e) {
    echo "خطأ: " . $e->getMessage();
}
