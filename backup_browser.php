<?php
header('Content-Type: application/json; charset=utf-8');
require_once "check.php";
require_once "def.php";
require_once "db.php";

if (!isset($_SESSION['shop_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized access.']);
    exit;
}
$shop_id = $_SESSION['shop_id'];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Get last SQLite creds from MySQL
    $stmt = $pdo->prepare("SELECT sqlite_creds FROM shops WHERE id = ?");
    $stmt->execute([$shop_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || !$row["sqlite_creds"]) {
        echo json_encode(['backups' => []]);
        exit;
    }

    $sqliteCreds = json_decode($row["sqlite_creds"], true);

    // 2. Download the SQLite ledger from Telegram
    if (isset($sqliteCreds["file_id"])) {
        $fileInfo = bot("getFile", ["file_id" => $sqliteCreds["file_id"]]);
        if (isset($fileInfo->result->file_path)) {

            $remotePath = $fileInfo->result->file_path;
            $content = file_get_contents("https://api.telegram.org/file/bot".API_KEY."/".$remotePath);

            // RANDOM FILENAME HERE
            $tempName = 'ledger_' . bin2hex(random_bytes(8)) . '.sqlite';
            file_put_contents($tempName, $content);

            // 3. Read the SQLite file and extract backup info
            $db = new SQLite3($tempName);
            $results = $db->query("SELECT id, date_sent FROM files ORDER BY date_sent DESC");

            $backups = [];
            while ($row = $results->fetchArray(SQLITE3_ASSOC)) {
                $backups[] = [
                    'id' => $row['id'],
                    'date' => $row['date_sent']
                ];
            }
            $db->close();

            unlink($tempName);

            echo json_encode(['backups' => $backups]);
        } else {
            echo json_encode(['backups' => []]);
        }
    } else {
        echo json_encode(['backups' => []]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'An error occurred: ' . $e->getMessage()]);
}
