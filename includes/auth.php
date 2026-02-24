<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

//  Basic login check 
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

//  Current user info 
function currentUser() {
    return [
        'id'   => $_SESSION['user_id']   ?? null,
        'name' => $_SESSION['user_name'] ?? 'User',
        'role' => $_SESSION['user_role'] ?? 'staff'
    ];
}

//  Role helpers 
function userRole() {
    return $_SESSION['user_role'] ?? 'staff';
}

function isAdmin() {
    return userRole() === 'admin';
}

function isKDS() {
    return userRole() === 'kds';
}

// Require login 
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /kitchenkart/login.php');
        exit;
    }
}

//  Require specific roles 
// use: requireRole('admin','manager');  // only these roles allowed
function requireRole(...$roles) {
    requireLogin();
    $role = userRole();

    if (!in_array($role, $roles, true)) {
        // Special handling for KDS users: force them to KDS screen
        if ($role === 'kds') {
            header('Location: /kitchenkart/pages/kds.php');
        } else {
            header('Location: /kitchenkart/pages/dashboard.php');
        }
        exit;
    }
}
