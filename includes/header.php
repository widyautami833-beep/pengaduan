
<?php
if (!isset($pageTitle)) {
    $pageTitle = 'Dashboard';
}

if (!isset($activeMenu)) {
    $activeMenu = 'dashboard';
}

$nama = $_SESSION['nama'] ?? 'Pengguna';
$role = $_SESSION['role'] ?? '';

?>

<link rel="stylesheet" href="../assets/css/style.css?v=2">

<?php require_once __DIR__ . '/sidebar.php'; ?>

<div class="main-content">

    <header class="topbar">

        <button class="mobile-menu" id="mobileMenu" type="button">
            ☰
        </button>

        <div class="topbar-left">
            <h2><?= e($pageTitle) ?></h2>
            <p>SI-Pengaduan / <?= e($pageTitle) ?></p>
        </div>

        <div class="topbar-right">

            <div class="topbar-user">
                <div class="avatar">
                    <?= strtoupper(substr($nama, 0, 1)) ?>
                </div>

                <div class="topbar-user-info">
                    <strong><?= e($nama) ?></strong>
                    <small><?= ucfirst(e($role)) ?></small>
                </div>
            </div>

        </div>

    </header>

    <main class="page-content">
