<?php
session_start();
require_once "db.php";

// Redirect to login if not logged in and no valid remember me cookie is found
if (!isset($_SESSION['logged_in'])) {

    if (isset($_COOKIE['rememberme'])) {
        $token = $_COOKIE['rememberme'];
        $now = date("Y-m-d H:i:s");

        $conn = new mysqli($host, $username, $password, $dbname);
        if ($conn->connect_error) {
            die("DB Connection Failed: " . $conn->connect_error);
        }

        // Fetch the user's shop details using the remember token
        $stmt = $conn->prepare(
            "SELECT s.id, s.title, s.username
             FROM shops s
             JOIN remember_tokens rt ON s.username = rt.user
             WHERE rt.token = ? AND rt.expires_at > ?"
        );
        $stmt->bind_param("ss", $token, $now);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $shop = $result->fetch_assoc();

            // Restore session variables from the database
            $_SESSION['logged_in'] = true;
            $_SESSION['shop_id'] = $shop['id'];
            $_SESSION['title'] = $shop['title'];
            $_SESSION['username'] = $shop['username'];
            echo "<script>console.log('yes')</script>";
        } else {
            // If the token is invalid or expired, redirect to login
            echo "<script>console.log('no')</script>";
            exit;
        }
    } else {
        // No session and no cookie, so redirect to login
        echo "<script>console.log('no')</script>";
        exit;
    }
}else{
    echo "<script>console.log('yes')</script>";
}
