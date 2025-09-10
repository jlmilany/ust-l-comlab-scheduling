<?php
session_start();
/**
 * Redirect to login if not authenticated
 */
function requireAuth() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit();
    }
}

/**
 * Check if the logged-in user has a specific role
 * 
 * @param string|array $roles - Single role or array of roles
 * @return bool
 */
function hasRole($roles) {
    if (!isset($_SESSION['role'])) {
        return false;
    }
    
    // Allow multiple roles check
    if (is_array($roles)) {
        return in_array($_SESSION['role'], $roles, true);
    }
    
    return $_SESSION['role'] === $roles;
}

/**
 * Convenience role checks
 */
function isAdmin() {
    return hasRole('ADMIN');
}

function isDean() {
    return hasRole('DEAN');
}

function isProgramChair() {
    return hasRole('PROGRAM_CHAIRPERSON');
}

function isTeacher() {
    return hasRole('TEACHER');
}

/**
 * Restrict page access to specific roles
 * 
 * @param string|array $roles - Allowed roles
 */
function requireRole($roles) {
    if (!hasRole($roles)) {
        // You can redirect or show 403 forbidden
        header('HTTP/1.1 403 Forbidden');
        echo "<h1>403 Forbidden</h1><p>You do not have permission to access this page.</p>";
        exit();
    }
}

/**
 * Password helpers
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Set user session data after successful login
 * 
 * @param array $userData - User data from database
 */
function setUserSession($userData) {
    $_SESSION['user_id'] = $userData['id'];
    $_SESSION['username'] = $userData['username'];
    $_SESSION['role'] = $userData['role'];
    $_SESSION['department_id'] = $userData['department_id'] ?? null;
    
    // Update last login time in database
    $pdo = require_once '../config/db.php';
    $updateQuery = "UPDATE admin_users SET last_login = NOW() WHERE id = :id";
    $stmt = $pdo->prepare($updateQuery);
    $stmt->bindParam(':id', $userData['id']);
    $stmt->execute();
}

/**
 * Destroy user session and logout
 */
function logout() {
    // Unset all session variables
    $_SESSION = array();
    
    // Destroy the session
    session_destroy();
    
    // Redirect to login page
    header('Location: ../login.php');
    exit();
}

/**
 * Check if user is logged in
 * 
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Get current user's role
 * 
 * @return string|null
 */
function getCurrentRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Get current user's ID
 * 
 * @return int|null
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user's username
 * 
 * @return string|null
 */
function getCurrentUsername() {
    return $_SESSION['username'] ?? null;
}

/**
 * Get current user's department ID
 * 
 * @return int|null
 */
function getCurrentDepartmentId() {
    return $_SESSION['department_id'] ?? null;
}
?>