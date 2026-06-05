<?php
require_once 'db.php';

try {
    // Establish database connection
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // SQL schema for the multi-tenant system
    $sql = "
    -- Drop old tables if they exist to ensure a fresh start
    DROP TABLE IF EXISTS `record`;
    DROP TABLE IF EXISTS `client`;
    DROP TABLE IF EXISTS `remember_tokens`;

    -- Create the 'shops' table to store tenant-specific information
    CREATE TABLE `shops` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `title` VARCHAR(255) NOT NULL,
      `owner_name` VARCHAR(255) NOT NULL,
      `owner_phone` VARCHAR(255) NOT NULL,
      `username` VARCHAR(255) NOT NULL UNIQUE,
      `password` VARCHAR(255) NOT NULL,
      `sqlite_creds` TEXT,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

    -- Create the 'clients' table, linked to shops
    CREATE TABLE `clients` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `shop_id` INT NOT NULL,
      `name` VARCHAR(255) NOT NULL,
      `phone` VARCHAR(30) NOT NULL,
      `date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      FOREIGN KEY (`shop_id`) REFERENCES `shops`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

    -- Create the 'records' table for debts, linked to both shops and clients
    CREATE TABLE `records` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `shop_id` INT NOT NULL,
      `client_id` INT NOT NULL,
      `amount` INT NOT NULL,
      `note` TEXT NOT NULL,
      `date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      FOREIGN KEY (`shop_id`) REFERENCES `shops`(`id`) ON DELETE CASCADE,
      FOREIGN KEY (`client_id`) REFERENCES `clients`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

    -- Recreate the 'remember_tokens' table for 'remember me' functionality
    CREATE TABLE `remember_tokens` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `user` VARCHAR(50),
      `token` VARCHAR(255),
      `expires_at` DATETIME
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    ";

    // Execute the SQL to create the new schema
    $pdo->exec($sql);

    echo "Database initialized successfully with the new multi-tenant schema.";

} catch (PDOException $e) {
    // Handle any errors during the process
    echo "Error initializing the database: " . $e->getMessage();
}
