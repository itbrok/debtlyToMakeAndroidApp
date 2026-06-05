<?php
require_once "db.php";
require_once "check.php";

// Ensure the user is logged in and the shop_id is available in the session
if (!isset($_SESSION['shop_id'])) {
    die(json_encode(['success' => false, 'message' => 'Unauthorized access.']));
}
$shop_id = $_SESSION['shop_id'];

// -------------------------------------------------
// BASE URL
// -------------------------------------------------
$BASE_URL = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://")
          . $_SERVER['HTTP_HOST']
          . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');

// -------------------------------------------------
// BACKUP FUNCTION
// -------------------------------------------------
function run_backup($name, $caption = '') {
    if (session_id() !== '') session_write_close(); // release session lock

    $url = $GLOBALS['BASE_URL'] . '/backup.php?name=' . urlencode($name) . '&caption=' . urlencode($caption);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    // Pass current cookies
    if (session_id() === '') session_start();
    $cookies = '';
    foreach ($_COOKIE as $key => $value) {
        $cookies .= $key . '=' . $value . '; ';
    }
    curl_setopt($ch, CURLOPT_COOKIE, $cookies);

    $response = curl_exec($ch);
    if ($response === false) {
        throw new Exception('cURL error: ' . curl_error($ch));
    }

    return $response;
}

// -------------------------------------------------
// RUN BACKUP BEFORE DELETE
// -------------------------------------------------
try {
    $x = run_backup("قبل الحذف");
    if ($x !== "OK") exit("خطا اثناء عمل النسخة الاحتياطيه\n$x");
} catch (Exception $e) {
    exit("خطا اثناء عمل النسخة الاحتياطيه\n" . $e->getMessage());
}

// -------------------------------------------------
// DATABASE OPERATION
// -------------------------------------------------
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if (isset($_POST['id'])) {
        $id = $_POST['id'];

        // Modified SQL to ensure the record belongs to the logged-in shop
        $stmt = $pdo->prepare("DELETE FROM records WHERE id = :id AND shop_id = :shop_id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->bindParam(':shop_id', $shop_id, PDO::PARAM_INT);

        if ($stmt->execute()) {
            if ($stmt->rowCount() > 0) {
                $cap = "حذف فقرة رقم $id";
                try {
                    run_backup("بعد الحذف", $cap);
                } catch (Exception $e) {
                    // Backup failed, but deletion already done
                }
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Record not found or you do not have permission.']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete record']);
        }

    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid ID']);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
