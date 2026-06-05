<?php
header('Content-Type: text/plain; charset=utf-8');
require_once "check.php";
require_once "def.php";
require_once "db.php";

if (!isset($_SESSION['shop_id'])) {
    http_response_code(401);
    echo "Unauthorized access.";
    exit;
}
$shop_id = $_SESSION['shop_id'];
$backup_id = isset($_GET['id']) ? $_GET['id'] : null;

if (!$backup_id) {
    http_response_code(400);
    echo "Backup ID is required.";
    exit;
}

$ledgerPath = null;
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("SELECT sqlite_creds FROM shops WHERE id = ?");
    $stmt->execute([$shop_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || !$row["sqlite_creds"]) {
        http_response_code(404);
        echo "No backup credentials found.";
        exit;
    }

    $sqliteCreds = json_decode($row["sqlite_creds"], true);

    if (isset($sqliteCreds["file_id"])) {
        $fileInfo = bot("getFile", ["file_id" => $sqliteCreds["file_id"]]);
        if (isset($fileInfo->result->file_path)) {
            $remotePath = $fileInfo->result->file_path;
            $ledgerContent = file_get_contents("https://api.telegram.org/file/bot".API_KEY."/".$remotePath);

            $ledgerPath = tempnam(sys_get_temp_dir(), 'ledger_');
            file_put_contents($ledgerPath, $ledgerContent);

            $db = new SQLite3($ledgerPath);
            $stmt = $db->prepare("SELECT file_id FROM files WHERE id = ?");
            $stmt->bindValue(1, $backup_id, SQLITE3_TEXT);
            $result = $stmt->execute();
            $backup_row = $result->fetchArray(SQLITE3_ASSOC);
            $db->close();

            if ($backup_row && isset($backup_row['file_id'])) {
                $backupFileInfo = bot("getFile", ["file_id" => $backup_row['file_id']]);
                if (isset($backupFileInfo->result->file_path)) {
                    $backupRemotePath = $backupFileInfo->result->file_path;
                    $backupContent = file_get_contents("https://api.telegram.org/file/bot".API_KEY."/".$backupRemotePath);

                    if ($backupContent !== false) {
                        $iv = substr($backupContent, 0, 16);
                        $encryptedData = substr($backupContent, 16);

                        $compressedData = openssl_decrypt($encryptedData, 'aes-256-cbc', $backUpSecurityKey, OPENSSL_RAW_DATA, $iv);
                        $sql_script = gzdecode($compressedData);

                        echo $sql_script;
                    } else {
                        http_response_code(500);
                        echo "Failed to download backup file.";
                    }
                } else {
                    http_response_code(404);
                    echo "Backup file not found in Telegram.";
                }
            } else {
                http_response_code(404);
                echo "Backup ID not found in the ledger.";
            }
        } else {
            http_response_code(404);
            echo "Ledger file not found in Telegram.";
        }
    } else {
        http_response_code(404);
        echo "No ledger file credential found.";
    }

} catch (Exception $e) {
    http_response_code(500);
    error_log("Error in fetch_backup.php: " . $e->getMessage());
    echo "An internal error occurred.";
} finally {
    if ($ledgerPath && file_exists($ledgerPath)) {
        unlink($ledgerPath);
    }
}
