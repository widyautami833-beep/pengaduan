
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function wajibLogin()
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit;
    }
}

function wajibRole($role)
{
    wajibLogin();

    if ($_SESSION['role'] !== $role) {
        header('Location: ../index.php');
        exit;
    }
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
