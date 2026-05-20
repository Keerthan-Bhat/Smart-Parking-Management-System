<?php
// Database Helper & Connection Handler
require_once __DIR__ . '/../config.php';

class DB {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            // First connect without database name to check if database exists
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            
            // Check and initialize database
            $this->checkAndInitializeDatabase();
        } catch (PDOException $e) {
            // Display clean error card if MySQL is down
            self::renderConnectionError($e->getMessage());
            exit;
        }
    }

    public static function getConnection() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance->pdo;
    }

    private function checkAndInitializeDatabase() {
        // Query to check if the database exists
        $stmt = $this->pdo->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '" . DB_NAME . "'");
        $exists = $stmt->fetch();

        if (!$exists) {
            // Create database
            $this->pdo->exec("CREATE DATABASE `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $this->pdo->exec("USE `" . DB_NAME . "`");

            // Load schema.sql
            $schemaFile = __DIR__ . '/../schema.sql';
            if (file_exists($schemaFile)) {
                $sql = file_get_contents($schemaFile);
                
                // Remove USE or CREATE DATABASE commands from schema.sql as we already did that
                // To safely execute multi-query schema
                $this->pdo->exec($sql);
            } else {
                throw new Exception("Schema file schema.sql not found at " . $schemaFile);
            }
        } else {
            // Database exists, just switch to it
            $this->pdo->exec("USE `" . DB_NAME . "`");
        }
    }

    private static function renderConnectionError($errorMessage) {
        // Set HTTP status code to 500
        header("HTTP/1.1 500 Internal Server Error");
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Database Connection Error</title>
            <style>
                body {
                    background-color: #0d0f14;
                    color: #f3f4f6;
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    height: 100vh;
                    margin: 0;
                }
                .error-card {
                    background: #161a22;
                    border: 1px solid #ef4444;
                    padding: 30px;
                    border-radius: 12px;
                    max-width: 500px;
                    width: 90%;
                    box-shadow: 0 10px 25px rgba(239, 68, 68, 0.1);
                    text-align: center;
                }
                h1 {
                    color: #ef4444;
                    margin-top: 0;
                    font-size: 24px;
                }
                p {
                    color: #9ca3af;
                    line-height: 1.6;
                }
                .code-box {
                    background: #0d0f14;
                    color: #f87171;
                    padding: 12px;
                    border-radius: 6px;
                    text-align: left;
                    font-family: monospace;
                    font-size: 14px;
                    overflow-x: auto;
                    margin: 20px 0;
                    border: 1px solid #374151;
                }
                .btn {
                    display: inline-block;
                    background: #ef4444;
                    color: white;
                    padding: 10px 20px;
                    text-decoration: none;
                    border-radius: 6px;
                    font-weight: 600;
                    transition: background 0.2s;
                }
                .btn:hover {
                    background: #dc2626;
                }
            </style>
        </head>
        <body>
            <div class="error-card">
                <h1>Database Connection Failed</h1>
                <p>Could not connect to the MySQL database server. Please ensure that MySQL is running in XAMPP and your credentials are correct.</p>
                <div class="code-box"><?php echo htmlspecialchars($errorMessage); ?></div>
                <p>Verify that your <strong>config.php</strong> settings match your database server configurations.</p>
                <a href="javascript:location.reload()" class="btn">Retry Connection</a>
            </div>
        </body>
        </html>
        <?php
    }
}
?>
