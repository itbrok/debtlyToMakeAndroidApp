<?php
require_once "db.php";
require_once "check.php";

/* ===============================
   تأكيد تسجيل الدخول
================================ */
if (!isset($_SESSION['shop_id'])) {
    die("Unauthorized access.");
}

$shop_id = $_SESSION['shop_id'];

/* ===============================
   BASE URL
================================ */
$BASE_URL = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://")
          . $_SERVER['HTTP_HOST']
          . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');

/* ===============================
   HTTP GET داخلي
================================ */
function http_get($url, &$err = null) {
    $ch = curl_init();
    $cookie = session_name() . '=' . session_id() . '; rememberme=' . ($_COOKIE['rememberme'] ?? '');

    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => ["Cookie: $cookie"],
    ]);

    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        $err = curl_error($ch);
        curl_close($ch);
        return false;
    }

    curl_close($ch);
    return $response;
}

/* ===============================
   BACKUP
================================ */
function run_backup($name, $caption = '') {
    if (session_id() !== '') session_write_close();

    $url = $GLOBALS['BASE_URL'] . '/backup.php';
    $url .= '?name=' . urlencode($name) . '&caption=' . urlencode($caption);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    if (session_id() === '') session_start();

    $cookies = '';
    foreach ($_COOKIE as $k => $v) {
        $cookies .= "$k=$v; ";
    }

    curl_setopt($ch, CURLOPT_COOKIE, $cookies);

    $response = curl_exec($ch);

    if ($response === false) {
        throw new Exception('cURL error: ' . curl_error($ch));
    }

    curl_close($ch);
    return $response;
}

try {

    /* ===============================
       اتصال قاعدة البيانات
    ================================ */
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    /* ===============================
       البيانات
    ================================ */
    $number      = $_POST['number'] ?? null;
    $note        = $_POST['note'] ?? null;
    $clientName  = $_POST['clientName'] ?? null;
    $clientPhone = $_POST['clientPhone'] ?? null;
    $clientId    = $_POST['clientId'] ?? null;

    if ($number === null || $note === null) {
        exit("الرجاء تزويد رقم الدين والملاحظة.");
    }

    /* ===============================
       بدء الترانزكشن
    ================================ */
    $pdo->beginTransaction();

    /* ===============================
       إضافة زبون جديد إذا غير موجود
    ================================ */
    if ($clientName && (!$clientId || $clientId == "0")) {

        $clientName = str_replace(
            ["ؤ", "أ", "ة", "ئ"],
            ["و", "ا", "ه", "ى"],
            $clientName
        );

        $stmt = $pdo->prepare("
            INSERT INTO clients (name, phone, shop_id)
            VALUES (:name, :phone, :shop_id)
        ");

        $stmt->execute([
            'name'    => $clientName,
            'phone'   => $clientPhone,
            'shop_id' => $shop_id
        ]);

        $clientId = $pdo->lastInsertId();

    } else {
        $clientId = intval($clientId);
    }

    /* ===============================
       جلب المجموع الحالي
    ================================ */
    session_write_close();

    $err = null;
    $totalJson = http_get($BASE_URL . "/fetch_records.php?id=" . urlencode($clientId), $err);

    session_start();

    if ($totalJson === false) {
        throw new Exception("فشل جلب مجموع السجلات: $err");
    }

    $decoded = json_decode($totalJson, true);
    $total   = isset($decoded['total']) ? floatval($decoded['total']) : 0;

    $num       = floatval($number);
    $newTotal  = $total + $num;

    /* ===============================
       حالة تسديد كامل
    ================================ */
    if ($newTotal == 0) {

        // حذف كل السجلات القديمة
        $stmt = $pdo->prepare("
            DELETE FROM records
            WHERE client_id = :client_id
              AND shop_id = :shop_id
        ");

        $stmt->execute([
            'client_id' => $clientId,
            'shop_id'   => $shop_id
        ]);

        // إضافة سجل تسديد
        $stmt = $pdo->prepare("
            INSERT INTO records (client_id, shop_id, amount, note)
            VALUES (:client_id, :shop_id, 0, :note)
        ");

        $stmt->execute([
            'client_id' => $clientId,
            'shop_id'   => $shop_id,
            'note'      => 'تم تسديد الحساب القديم بتاريخ '
        ]);

    } else {

        /* ===============================
           إضافة سجل طبيعي
        ================================ */
        $stmt = $pdo->prepare("
            INSERT INTO records (client_id, shop_id, amount, note)
            VALUES (:client_id, :shop_id, :amount, :note)
        ");

        $stmt->execute([
            'client_id' => $clientId,
            'shop_id'   => $shop_id,
            'amount'    => $num,
            'note'      => $note
        ]);
    }

    /* ===============================
       تأكيد العملية
    ================================ */
    $pdo->commit();

    echo json_encode([
        'success' => true,
        'client' => [
            'uid'   => $clientId,
            'name'  => $clientName,
            'phone' => $clientPhone,
            'debt'  => $num
        ]
    ]);

} catch (Exception $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    exit("Database error: " . $e->getMessage());
}

/* ===============================
   BACKUP بعد العملية
================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    run_backup("بعد");
}
