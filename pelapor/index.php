
<?php
require_once '../config/auth.php';
require_once '../config/database.php';

wajibRole('pelapor');

$id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(status='Baru') AS baru,
        SUM(status='Diproses') AS diproses,
        SUM(status='Selesai') AS selesai
    FROM complaints
    WHERE user_id=?
");

$stmt->execute([$id]);
$stats = $stmt->fetch();

$stmt = $pdo->prepare("
    SELECT c.*, cat.nama_kategori
    FROM complaints c
    JOIN categories cat ON c.category_id=cat.id
    WHERE c.user_id=?
    ORDER BY c.tanggal DESC
    LIMIT 5
");

$stmt->execute([$id]);
$recent = $stmt->fetchAll();

$namaPelapor = $_SESSION['nama'] ?? 'Pelapor';
$inisialPelapor = strtoupper(substr($namaPelapor, 0, 1));

$pageTitle = 'Dashboard Pelapor';
$activeMenu = 'dashboard';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | SI-Pengaduan</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php require '../includes/header.php'; ?>

<section class="reporter-hero">
    <div class="reporter-hero-content">
        <div class="reporter-eyebrow">
            <span></span>
            PORTAL LAYANAN PENGADUAN
        </div>

        <h1>Suara Anda,<br><span>Perubahan Bersama.</span></h1>

        <p>
            Selamat datang, <?= e($namaPelapor) ?>.
            Sampaikan aspirasi dan pantau perkembangan pengaduan
            Anda melalui satu tempat.
        </p>

        <div class="reporter-hero-actions">
            <a href="tambah.php" class="reporter-primary-btn">
                Buat Pengaduan <span>↗</span>
            </a>

            <a href="riwayat.php" class="reporter-secondary-btn">
                Lihat Riwayat
            </a>
        </div>
    </div>

    <div class="reporter-hero-art">
        <div class="reporter-art-circle circle-one"></div>
        <div class="reporter-art-circle circle-two"></div>

        <div class="reporter-profile-card">
            <div class="reporter-avatar">
                <?= e($inisialPelapor) ?>
            </div>
            <div>
                <span class="reporter-profile-label">AKUN PELAPOR</span>
                <strong><?= e($namaPelapor) ?></strong>
                <small>Pengguna layanan sekolah</small>
            </div>
            <div class="reporter-profile-mark">✦</div>
        </div>

        <div class="reporter-note-card">
            <span class="reporter-note-icon">✎</span>
            <div>
                <strong>Setiap laporan berarti</strong>
                <small>Terima kasih telah berpartisipasi.</small>
            </div>
        </div>
    </div>
</section>

<div class="reporter-section-heading">
    <div>
        <span class="reporter-section-label">RINGKASAN AKTIVITAS</span>
        <h2>Pengaduan Saya</h2>
        <p>Ringkasan perkembangan seluruh laporan yang Anda kirimkan.</p>
    </div>
</div>

<div class="reporter-stats-grid">

    <div class="reporter-stat-card reporter-stat-total">
        <div class="reporter-stat-top">
            <span>Total Pengaduan</span>
            <div class="reporter-stat-icon">▤</div>
        </div>
        <div class="reporter-stat-number"><?= (int)($stats['total'] ?? 0) ?></div>
        <div class="reporter-stat-caption">Seluruh laporan Anda</div>
        <div class="reporter-stat-line"></div>
    </div>

    <div class="reporter-stat-card">
        <div class="reporter-stat-top">
            <span>Pengaduan Baru</span>
            <div class="reporter-stat-icon">◷</div>
        </div>
        <div class="reporter-stat-number"><?= (int)($stats['baru'] ?? 0) ?></div>
        <div class="reporter-stat-caption">Menunggu penanganan</div>
        <div class="reporter-stat-line"></div>
    </div>

    <div class="reporter-stat-card">
        <div class="reporter-stat-top">
            <span>Sedang Diproses</span>
            <div class="reporter-stat-icon">↻</div>
        </div>
        <div class="reporter-stat-number"><?= (int)($stats['diproses'] ?? 0) ?></div>
        <div class="reporter-stat-caption">Dalam penanganan petugas</div>
        <div class="reporter-stat-line"></div>
    </div>

    <div class="reporter-stat-card">
        <div class="reporter-stat-top">
            <span>Pengaduan Selesai</span>
            <div class="reporter-stat-icon">✓</div>
        </div>
        <div class="reporter-stat-number"><?= (int)($stats['selesai'] ?? 0) ?></div>
        <div class="reporter-stat-caption">Laporan telah diselesaikan</div>
        <div class="reporter-stat-line"></div>
    </div>

</div>

<section class="reporter-history-panel">
    <div class="reporter-history-header">
        <div>
            <span class="reporter-section-label">AKTIVITAS TERBARU</span>
            <h2>Riwayat Pengaduan</h2>
            <p>Lima pengaduan terakhir yang telah Anda sampaikan.</p>
        </div>

        <a href="riwayat.php" class="reporter-history-link">
            Lihat Semua <span>→</span>
        </a>
    </div>

    <div class="reporter-table-wrap">
        <table class="reporter-table">
            <thead>
                <tr>
                    <th>Nomor Pengaduan</th>
                    <th>Judul Pengaduan</th>
                    <th>Kategori</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!$recent): ?>
                    <tr>
                        <td colspan="5">
                            <div class="reporter-empty">
                                <div class="reporter-empty-icon">▤</div>
                                <strong>Belum Ada Pengaduan</strong>
                                <p>Anda belum mengirimkan pengaduan. Mulai sampaikan laporan pertama Anda.</p>
                                <a href="tambah.php">Buat Pengaduan Sekarang →</a>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($recent as $row): ?>
                    <tr>
                        <td>
                            <span class="reporter-number">
                                <?= e($row['nomor_pengaduan']) ?>
                            </span>
                        </td>

                        <td>
                            <strong class="reporter-complaint-title">
                                <?= e($row['judul']) ?>
                            </strong>
                        </td>

                        <td>
                            <span class="reporter-category">
                                <?= e($row['nama_kategori']) ?>
                            </span>
                        </td>

                        <td>
                            <span class="reporter-date">
                                <?= date('d M Y', strtotime($row['tanggal'])) ?>
                            </span>
                        </td>

                        <td>
                            <span class="reporter-status status-<?= strtolower($row['status']) ?>">
                                <span></span>
                                <?= e($row['status']) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="reporter-history-footer">
        <span>Menampilkan maksimal 5 pengaduan terbaru</span>
        <a href="riwayat.php">Buka seluruh riwayat →</a>
    </div>
</section>

<?php require '../includes/footer.php'; ?>
</body>
</html>
