<?php
session_start();

require_once __DIR__ . '/db.php';

class Auth {
    
    public static function login($email, $password) {
        $pdo = Database::getInstance();
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['logged_in'] = true;
            
            // Redirect based on role
            switch ($user['role']) {
                case 'admin':
                    header("Location: admin/dashboard.php");
                    break;
                case 'stylist':
                    header("Location: stylist/dashboard.php");
                    break;
                case 'receptionist':
                    header("Location: reception/dashboard.php");
                    break;
            }
            exit();
        }
        
        return false;
    }
    
    public static function logout() {
        session_destroy();
        header("Location: login.php");
        exit();
    }
    
    public static function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            header("Location: login.php");
            exit();
        }
    }
    
    public static function requireRole($allowedRoles) {
        self::requireLogin();
        
        if (!in_array($_SESSION['user_role'], $allowedRoles)) {
            header("Location: login.php");
            exit();
        }
    }
    
    public static function getUser() {
        if (self::isLoggedIn()) {
            return [
                'id' => $_SESSION['user_id'],
                'role' => $_SESSION['user_role'],
                'name' => $_SESSION['user_name']
            ];
        }
        return null;
    }
}
?>