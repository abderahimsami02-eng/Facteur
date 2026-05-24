<?php
require_once __DIR__ . '/config.php';

function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
}

function isLoggedIn(): bool {
    startSession();
    return !empty($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

function login(string $username, string $password): bool {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM utilisateurs WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        startSession();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        return true;
    }
    return false;
}

function logout(): void {
    startSession();
    session_destroy();
    header('Location: login.php');
    exit;
}

function currentUser(): array {
    startSession();
    return ['id' => $_SESSION['user_id'] ?? 0, 'username' => $_SESSION['username'] ?? '', 'role' => $_SESSION['role'] ?? ''];
}

// Définir BASE_URL dynamiquement
if (!defined('BASE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $path = dirname($_SERVER['SCRIPT_NAME'] ?? '');
    // Remonter au dossier racine si on est dans un sous-dossier
    $base = rtrim(str_replace('pages', '', $path), '/\\') . '/';
    define('BASE_URL', $protocol . '://' . $host . $base);
}
