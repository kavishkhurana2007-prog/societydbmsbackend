
<?php

function getDBConnection() {
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '3306';
    $dbname = getenv('DB_NAME') ?: 'nsut_society_management';
    $username = getenv('DB_USER') ?: 'root';
    $password = getenv('DB_PASS') ?: '';
    $sslCa = getenv('DB_SSL_CA');

    $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";

    if ($sslCa) {
        $dsn .= ";sslmode=verify-ca;sslrootcert='$sslCa'";
    }

    try {
        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);

        return $pdo;

    } catch (PDOException $e) {
        error_log("Database connection failed: " . $e->getMessage());

        http_response_code(500);
        header('Content-Type: application/json');

        die(json_encode([
            "success" => false,
            "message" => "Database connection failed"
        ]));
    }
}

$pdo = getDBConnection();
