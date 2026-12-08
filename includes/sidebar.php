
<?php

// Fungsi untuk mengamankan output
if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$role = $_SESSION['role'] ?? '';
$nama = $_SESSION['nama'] ?? 'Pengguna';
$activeMenu = $activeMenu ?? '';

$menus = [
    'admin' => [
        ['label' => 'Dashboard', 'url' => 'index.php', 'icon' => '▦', 'key' => 'dashboard'],
        ['label' => 'Data Pengguna', 'url' => 'users.php', 'icon' => '♙', 'key' => 'users'],
        ['label' => 'Kategori', 'url' => 'categories.php', 'icon' => '▤', 'key' => 'categories'],
        ['label' => 'Data Pengaduan', 'url' => 'complaints.php', 'icon' => '▧', 'key' => 'complaints'],
    ],

    'petugas' => [
        ['label' => 'Dashboard', 'url' => 'index.php', 'icon' => '▦', 'key' => 'dashboard'],
        ['label' => 'Data Pengaduan', 'url' => 'complaints.php', 'icon' => '▧', 'key' => 'complaints'],
    ],

    'pelapor' => [
        ['label' => 'Dashboard', 'url' => 'index.php', 'icon' => '▦', 'key' => 'dashboard'],
        ['label' => 'Buat Pengaduan', 'url' => 'tambah.php', 'icon' => '＋', 'key' => 'tambah'],
        ['label' => 'Riwayat Pengaduan', 'url' => 'riwayat.php', 'icon' => '◷', 'key' => 'riwayat'],
        ['label' => 'Profil Saya', 'url' => 'profil.php', 'icon' => '♙', 'key' => 'profil'],
    ]
];

$basePath = '../' . $role . '/';

?>

<aside class="sidebar" id="sidebar">

    <div class="sidebar-brand">
        <div class="sidebar-logo">S</div>

        <div>
            <h3>SI-PENGADUAN</h3>
            <small>Layanan Sekolah</small>
        </div>
    </div>

    <div class="sidebar-content">

        <div class="menu-label">MENU UTAMA</div>

        <?php if (isset($menus[$role])): ?>
            <?php foreach ($menus[$role] as $menu): ?>

                <a
                    href="<?= e($basePath . $menu['url']) ?>"
                    class="menu-link <?= $activeMenu === $menu['key'] ? 'active' : '' ?>"
                >
                    <span class="menu-icon">
                        <?= e($menu['icon']) ?>
                    </span>

                    <span>
                        <?= e($menu['label']) ?>
                    </span>
                </a>

            <?php endforeach; ?>
        <?php endif; ?>

        <div class="menu-label">AKUN</div>

        <a href="../logout.php" class="menu-link">
            <span class="menu-icon">↪</span>
            <span>Keluar</span>
        </a>

    </div>

    <div class="sidebar-bottom">
        <div class="profile-mini">

            <div class="avatar">
                <?= strtoupper(substr($nama, 0, 1)) ?>
            </div>

            <div>
                <strong><?= e($nama) ?></strong>
                <small><?= e(ucfirst($role)) ?></small>
            </div>

        </div>
    </div>

</aside>

<div class="sidebar-overlay" id="sidebarOverlay"></div>
