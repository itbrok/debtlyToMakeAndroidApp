<?php
if(str_starts_with($_SERVER['HTTP_USER_AGENT'], "DebtlyApp")){
    ?>

    <!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>تحميل التحديث</title>
<style>
  body {
    font-family: system-ui, sans-serif;
    margin: 0;
    background: linear-gradient(135deg, #60a5fa, #2563eb);
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
    color: #fff;
    text-align: center;
  }
  .download-box {
    background: rgba(255, 255, 255, 0.1);
    padding: 30px 20px;
    border-radius: 20px;
    backdrop-filter: blur(10px);
    width: 90%;
    max-width: 400px;
  }
  .download-box h1 {
    font-size: 24px;
    margin-bottom: 16px;
  }
  .download-box p {
    font-size: 16px;
    margin-bottom: 24px;
    line-height: 1.5;
  }
  .download-box a {
    display: inline-block;
    padding: 16px 32px;
    font-size: 18px;
    background: #ffffff;
    color: #2563eb;
    text-decoration: none;
    font-weight: 700;
    border-radius: 12px;
    box-shadow: 0 6px 12px rgba(0,0,0,0.15);
    transition: transform 0.2s, background 0.2s;
  }
  .download-box a:hover {
    transform: scale(1.05);
    background: #f3f4f6;
  }
  .icon {
    font-size: 60px;
    margin-bottom: 16px;
  }
</style>
</head>
<body>

<div class="download-box">
  <div class="icon">⬇️</div>
  <h1>تحديث جديد جاهز للتحميل</h1>
  <p>استمتع بأداء أفضل وتجربة محسّنة. اضغط على الزر أدناه لبدء التحميل مباشرةً على جهازك.</p>
  <a href="download.php">تحميل التحديث</a>
</div>

</body>
</html>


    <?php
    //ok
    exit;
}

$file = 'app.apk'; // مسار ملف apk

if (!file_exists($file)) {
    http_response_code(404);
    exit('File not found');
}

header('Content-Description: File Transfer');
header('Content-Type: application/vnd.android.package-archive');
header('Content-Disposition: attachment; filename="' . basename($file) . '"');
header('Content-Length: ' . filesize($file));
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: public');
header('Expires: 0');

readfile($file);
exit;
