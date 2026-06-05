<?php
session_start();
require_once "db.php";

$subscription = [
    'status'   => false,
    'end_date' => null,
    'start_date' => null,
    'plan_id'  => null
];

// Redirect to login if not logged in and no valid remember me cookie is found
if (!isset($_SESSION['logged_in'])) {

    if (isset($_COOKIE['rememberme'])) {
        $token = $_COOKIE['rememberme'];
        $now   = date("Y-m-d H:i:s");

        $conn = new mysqli($host, $username, $password, $dbname);
        if ($conn->connect_error) {
            die("DB Connection Failed: " . $conn->connect_error);
        }

        // Fetch shop + subscription info
        $stmt = $conn->prepare(
            "SELECT 
                s.id,
                s.title,
                s.username,
                s.plan_id,
                s.sub_end,
                s.sub_status,
                s.sub_start
             FROM shops s
             JOIN remember_tokens rt ON s.username = rt.user
             WHERE rt.token = ?
               AND rt.expires_at > ?"
        );
        $stmt->bind_param("ss", $token, $now);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $shop = $result->fetch_assoc();

            // Restore session
            $_SESSION['logged_in'] = true;
            $_SESSION['shop_id']   = (int)$shop['id'];
            $_SESSION['title']     = $shop['title'];
            $_SESSION['username']  = $shop['username'];

            // Subscription check
            if (
                $shop['sub_status'] === 'active' &&
                strtotime($shop['sub_end']) >= time()
            ) {
                $subscription = [
                    'status'   => true,
                    'end_date' => $shop['sub_end'],
                    'start_date' => $shop['sub_start'],
                    'plan_id'  => (int)$shop['plan_id']
                ];
            } else {
                // Expire subscription if needed
                $upd = $conn->prepare(
                    "UPDATE shops
                     SET sub_status = 'expired'
                     WHERE id = ?"
                );
                $upd->bind_param("i", $shop['id']);
                $upd->execute();
            }

        } else {
            header("Location: login.php");
            exit;
        }

    } else {
        header("Location: login.php");
        exit;
    }
}

// If already logged in via session → fetch subscription
if (isset($_SESSION['logged_in'])) {

    $conn = new mysqli($host, $username, $password, $dbname);
    if ($conn->connect_error) {
        die("DB Connection Failed: " . $conn->connect_error);
    }

    $stmt = $conn->prepare(
        "SELECT *
         FROM shops
         WHERE id = ?"
    );
    $stmt->bind_param("i", $_SESSION['shop_id']);
    $stmt->execute();
    $shop = $stmt->get_result()->fetch_assoc();

    if (
        ($shop &&
        $shop['sub_status'] === 'active' &&
        strtotime($shop['sub_end']) >= time()) ||
        $shop['plan_id'] == 4

    ) {
        $subscription = [
            'status'   => true,
            'end_date' => date('d/m/Y', strtotime($shop['sub_end'])),
            'start_date' => date('d/m/Y', strtotime($shop['sub_start'])),
            'plan_id'  => (int)$shop['plan_id']
        ];
    }
}
