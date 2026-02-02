<?php
session_start();

// Clear session data
$_SESSION = [];

// Delete remember me cookie if exists
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
    
    // Remove token from users.json
    if (isset($_SESSION['user'])) {
        $username = $_SESSION['user'];
        
        if (file_exists('users.json')) {
            $users = json_decode(file_get_contents('users.json'), true) ?? [];
            
            if (isset($users[$username])) {
                $users[$username]['remember_token'] = null;
                file_put_contents('users.json', json_encode($users, JSON_PRETTY_PRINT));
            }
        }
    }
}

// Destroy the session
session_destroy();

// Set flash message
session_start();
$_SESSION['flash_success'] = 'You have been logged out successfully.';

// Redirect to login page
header('Location: login.php');
exit;
