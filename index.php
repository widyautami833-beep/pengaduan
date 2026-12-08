
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'];

switch ($role) {
    case 'admin':
        header('Location: admin/index.php');
        break;

    case 'petugas':
        header('Location: petugas/index.php');
        break;

    case 'pelapor':
        header('Location: pelapor/index.php');
        break;

    default:
        session_destroy();
        header('Location: login.php');
        break;
}

exit;
