<?php
require_once "check.php";
require_once "def.php";

if (!isset($_SESSION['shop_id'])) {
    die("Unauthorized access.");
}

$shop_id = $_SESSION['shop_id'];
include_once "db.php";

// Connect to MySQL via PDO for SQLite operations
$pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// ========= CREATE NORMAL SQL BACKUP ========= //
$date = date('Y-m-d_H-i-s');
$shop_title_safe = preg_replace('/[^a-zA-Z0-9_-]/', '_', $_SESSION['title']);
$backup_file = "database_{$shop_title_safe}_{$date}.sql";

$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$tables = ['clients', 'records'];
$sql_script = "";

foreach ($tables as $table) {
    $result = $conn->query("SHOW CREATE TABLE $table");
    $row = $result->fetch_row();
    $sql_script .= "\n\n" . $row[1] . ";\n\n";

    $result = $conn->query("SELECT * FROM $table WHERE shop_id = $shop_id");
    $colCount = $result->field_count;

    while ($row = $result->fetch_row()) {
        $sql_script .= "INSERT INTO $table VALUES(";
        for ($i=0; $i<$colCount; $i++) {
            $val = $row[$i] ? addslashes($row[$i]) : "";
            $sql_script .= '"' . $val . '"';
            if ($i < $colCount - 1) $sql_script .= ",";
        }
        $sql_script .= ");\n";
    }
}

if (!empty($sql_script)) {

    echo "OK";

    // --- Step 1: Compress ---
    $compressedData = gzencode($sql_script, 9);

    // --- Step 2: Encrypt ---
    $iv = random_bytes(16);
    $encryptedData = openssl_encrypt($compressedData, 'aes-256-cbc', $backUpSecurityKey, OPENSSL_RAW_DATA, $iv);

    $encryptedFileContent = $iv . $encryptedData;
    $encryptedFile = "database_{$title}_{$date}.enc";
    file_put_contents($encryptedFile, $encryptedFileContent);

    $caption = "#DebtSQLBackUp for {$title}\n" . @$_GET["caption"];

    // --- Step 3: Send encrypted file ---
    $sent = bot('sendDocument', [
        'chat_id' => TELEGRAM_CHANNEL_ID,
        'document' => new CURLFile(realpath($encryptedFile)),
        "caption" => $caption
    ]);

    unlink($encryptedFile);

    $newSQLCreds = [
        "file_id" => $sent->result->document->file_id,
        "file_unique_id" => $sent->result->document->file_unique_id,
        "file_name" => $sent->result->document->file_name ?? null,
        "mime_type" => $sent->result->document->mime_type ?? null
    ];

    // ========= ROLLING SQLITE LEDGER SYSTEM ========= //

    // RANDOM LEDGER FILENAME
    $ledgerFile = 'ledger_' . bin2hex(random_bytes(8)) . '.sqlite';

    // 1) Get last SQLite creds
    $stmt = $pdo->prepare("SELECT sqlite_creds FROM shops WHERE id = ?");
    $stmt->execute([$shop_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    $sqliteCreds = $row && $row["sqlite_creds"] ? json_decode($row["sqlite_creds"], true) : null;

    // 2) If previous SQLite exists, download it
    if ($sqliteCreds && isset($sqliteCreds["file_id"])) {

        $fileInfo = bot("getFile", ["file_id" => $sqliteCreds["file_id"]]);

        if (isset($fileInfo->result->file_path)) {
            $remotePath = $fileInfo->result->file_path;
            $content = file_get_contents("https://api.telegram.org/file/bot".API_KEY."/".$remotePath);
            file_put_contents($ledgerFile, $content);
        }

    } else {
        // Create empty sqlite
        $db = new SQLite3($ledgerFile);
        $db->exec("CREATE TABLE IF NOT EXISTS files (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            file_id TEXT,
            file_unique_id TEXT,
            file_name TEXT,
            mime_type TEXT,
            date_sent TEXT
        )");
        $db->close();
    }

    // 3) Append new SQL backup info
    $db = new SQLite3($ledgerFile);

    $stmt = $db->prepare("
        INSERT INTO files (file_id, file_unique_id, file_name, mime_type, date_sent)
        VALUES (:fid, :uniq, :name, :mime, :date)
    ");

    $stmt->bindValue(":fid",  $newSQLCreds["file_id"]);
    $stmt->bindValue(":uniq", $newSQLCreds["file_unique_id"]);
    $stmt->bindValue(":name", $newSQLCreds["file_name"]);
    $stmt->bindValue(":mime", $newSQLCreds["mime_type"]);
    $stmt->bindValue(":date", date("Y-m-d H:i:s"));

    $stmt->execute();

    $db->close();

    // 4) Send updated SQLite ledger
    $sentSqlite = bot("sendDocument", [
        "chat_id" => TELEGRAM_CHANNEL_ID,
        "document" => new CURLFile($ledgerFile, "application/octet-stream", "history-$shop_id.sqlite")
    ]);

    $sqliteSentCreds = [
        "file_id" => $sentSqlite->result->document->file_id,
        "file_unique_id" => $sentSqlite->result->document->file_unique_id
    ];

    // 5) Save new sqlite creds
    $stmt = $pdo->prepare("UPDATE shops SET sqlite_creds = ? WHERE id = ?");
    $stmt->execute([json_encode($sqliteSentCreds), $shop_id]);

    // 6) Delete local SQLite
    unlink($ledgerFile);

} else {
    echo "No data found to back up for this shop.";
}

$conn->close();
