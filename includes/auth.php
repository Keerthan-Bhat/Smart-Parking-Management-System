<?php
// Authentication & Authorization Helper
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/db.php';

class Auth {
    
    // Check if the user is logged in
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']) && isset($_SESSION['role']);
    }

    // Protect routes: Redirect to login if not authenticated
    public static function checkAuth() {
        if (!self::isLoggedIn()) {
            header("Location: index.php");
            exit;
        }
    }

    // Check if the current user is an admin
    public static function isAdmin() {
        return self::isLoggedIn() && $_SESSION['role'] === 'admin';
    }

    // Protect routes: Restrict to Admins only
    public static function requireAdmin() {
        self::checkAuth();
        if (!self::isAdmin()) {
            // Send to access denied or dashboard with message
            $_SESSION['flash_error'] = "Access Denied: You do not have permission to view this page.";
            header("Location: dashboard.php");
            exit;
        }
    }

    // Get current logged-in user details
    public static function getCurrentUser() {
        if (!self::isLoggedIn()) return null;
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'name' => $_SESSION['name'],
            'role' => $_SESSION['role']
        ];
    }

    // Login process
    public static function login($username, $password) {
        $username = trim($username);
        if (empty($username) || empty($password)) {
            return "Please enter both username and password.";
        }

        try {
            $db = DB::getConnection();
            $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['role'] = $user['role'];
                
                // Clear any flash errors
                unset($_SESSION['flash_error']);
                return true;
            }
            return "Invalid username or password.";
        } catch (PDOException $e) {
            return "Database error during login: " . $e->getMessage();
        }
    }

    // Logout process
    public static function logout() {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }
}
?>
