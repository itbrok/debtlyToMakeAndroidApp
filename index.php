<?php

require_once "check.php";
require_once "def.php";

if($_SERVER['REQUEST_METHOD'] == 'GET'){
    echo '  <link rel="preconnect" href="https://fonts.googleapis.com">
            <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
            <link href="https://fonts.googleapis.com/css2?family=Rubik:ital,wght@0,300..900;1,300..900&display=swap" rel="stylesheet">
            <script src="public/js/jquery.min.js"></script>
            ';






    // View function with navbar injection
    function view($path, $search = "", $replace = ""){
        $contents = file_get_contents($path);
        
        $glob_style = '<style>' . file_get_contents("public/style.css") . '</style>';
        // Inject navbar before closing </body>
        $contents = str_replace('</body>', $glob_style . '</body>', $contents);

        echo str_replace($search, $replace, $contents);
    }

    $views = [
        "settings"   => "public/settings.html",
        "stats"      => "public/stats.html",
        "listall"    => "public/listall.html",
        "insert"     => "public/insert.html",
        "delete"     => "public/delete_client.html",
        "bottom-nav" => "public/bottom-nav.html",
        "update"     => "public/update_name.html"
    ];
    $requested_view = @$_GET["p"] ?: "";
    
    if(str_starts_with($_SERVER['HTTP_USER_AGENT'], "DebtlyApp")){
        $appInfo = explode("-", $_SERVER['HTTP_USER_AGENT']);
        $appVersion = $appInfo[1];
        $appOS = $appInfo[2];
        $appCodebase = $appInfo[3];

        if($appVersion != CURRENT_APP_VERSION){
            echo "<script>console.log('downloadupdate');</script>";
        }
    }


    if(array_key_exists($requested_view, $views)){
        if($requested_view == "bottom-nav" && !$subscription["status"])
            echo "<script>console.log('subscription expired');</script>";
        view($views[$requested_view]);   
    }else{
        view("public/index1.html", "#TITLE", $title);
    }
}else if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $do = $_POST['do'];
    switch ($do) {
        case "get_subscription_status":
            echo $subscription["status"] ? "true" : "false";
        break;
        case "get_subscription_details":
            echo json_encode([
                "plan_type" => $subscription["plan_id"] ? get_plan_details($subscription["plan_id"])['name'] : null,
                "status" => $subscription["status"],
                "start_date" => $subscription["start_date"],
                "end_date"  => $subscription["end_date"]
            ]);
        break;
        case "renew-subscription":
            $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $code   = trim($_POST['subscriptionCode'] ?? '');
            $shopId = (int) $_SESSION['shop_id'];

            if ($code === '') {
                echo json_encode([
                    'success' => false,
                    'message' => 'كود التفعيل فارغ'
                ]);
                exit;
            }

            // جلب كود التفعيل
            $stmt = $pdo->prepare("
                SELECT rc.id, rc.plan_id, p.duration_days
                FROM redeem_codes rc
                JOIN plans p ON p.id = rc.plan_id
                WHERE rc.code = :code
                AND rc.is_used = 0
                LIMIT 1
            ");
            $stmt->execute(['code' => $code]);
            $redeem = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$redeem) {
                echo json_encode([
                    'success' => false,
                    'message' => 'كود التفعيل غير صالح أو مستخدم'
                ]);
                exit;
            }

            // حساب تواريخ الاشتراك
            $start = date('Y-m-d H:i:s');
            $end   = date(
                'Y-m-d H:i:s',
                strtotime("+{$redeem['duration_days']} days")
            );

            // تحديث الاشتراك في shops
            $stmt = $pdo->prepare("
                UPDATE shops
                SET plan_id    = :plan_id,
                    sub_start  = :start,
                    sub_end    = :end,
                    sub_status = 'active'
                WHERE id = :shop_id
            ");
            $stmt->execute([
                'plan_id' => $redeem['plan_id'],
                'start'   => $start,
                'end'     => $end,
                'shop_id' => $shopId
            ]);

            // تعليم الكود كمستخدم
            $stmt = $pdo->prepare("
                UPDATE redeem_codes
                SET is_used = 1,
                    used_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute(['id' => $redeem['id']]);

            echo json_encode([
                'success' => true
            ]);
            exit;
        break;
    }
}

exit;
?>
