
<?php
require_once '../config/auth.php';
require_once '../config/database.php';

wajibRole('petugas');

$total = $pdo->query("SELECT COUNT(*) FROM complaints")->fetchColumn();
$baru = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status='Baru'")->fetchColumn();
$diproses = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status='Diproses'")->fetchColumn();
$selesai = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status='Selesai'")->fetchColumn();

$recent = $pdo->query("
    SELECT c.*, u.nama, cat.nama_kategori
    FROM complaints c
    JOIN users u ON c.user_id=u.id
    JOIN categories cat ON c.category_id=cat.id
    ORDER BY c.tanggal DESC
    LIMIT 5
")->fetchAll();

$pageTitle = 'Dashboard Petugas';
$activeMenu = 'dashboard';

$namaPetugas = $_SESSION['nama'] ?? 'Petugas';
$inisialPetugas = strtoupper(substr($namaPetugas, 0, 1));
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

<!-- HERO PETUGAS -->
<section class="admin-hero officer-hero">

    <div class="admin-hero-content">

        <div class="admin-kicker">
            <span class="kicker-line"></span>
            PUSAT PENANGANAN PENGADUAN
        </div>

        <h1>
            Ruang Kerja<br>
            <span>Petugas Layanan.</span>
        </h1>

        <p>
            Selamat datang, <?= e($namaPetugas) ?>.
            Pantau laporan yang masuk, perbarui status penanganan,
            dan pastikan setiap pengaduan mendapatkan perhatian.
        </p>

        <div class="admin-hero-bottom">

            <div class="hero-admin-profile">
                <div class="hero-avatar">
                    <?= e($inisialPetugas) ?>
                </div>

                <div>
                    <strong><?= e($namaPetugas) ?></strong>
                    <small>Petugas Pengaduan</small>
                </div>
            </div>

            <div class="hero-date">
                <span class="hero-date-label">TANGGAL HARI INI</span>
                <strong><?= date('d / m / Y') ?></strong>
            </div>

        </div>

    </div>

    <div class="admin-hero-decoration">
        <div class="hero-circle hero-circle-one"></div>
        <div class="hero-circle hero-circle-two"></div>

        <div class="hero-emblem officer-emblem">
            <span>PL</span>
            <small>LAYANAN</small>
        </div>

        <div class="hero-side-text">COMPLAINT SERVICE</div>
    </div>

</section>

<!-- SECTION HEADING -->
<div class="admin-section-heading">

    <div>
        <span class="section-overline">MONITORING PENGADUAN</span>
        <h2>Status Penanganan</h2>
        <p>Ringkasan seluruh pengaduan yang tercatat dalam sistem.</p>
    </div>

    <div class="admin-section-note">
        <span class="note-dot"></span>
        Monitoring aktif
    </div>

</div>

<!-- STATISTICS -->
<section class="admin-stats-grid">

    <article class="admin-stat-card stat-complaints">
        <div class="admin-stat-top">
            <span class="admin-stat-caption">TOTAL PENGADUAN</span>
            <span class="admin-stat-symbol">01</span>
        </div>

        <div class="admin-stat-main">
            <strong><?= number_format((int)$total) ?></strong>
            <div class="admin-stat-icon">▤</div>
        </div>

        <div class="admin-stat-footer">
            <span>Seluruh laporan masuk</span>
            <span class="stat-arrow">↗</span>
        </div>
    </article>

    <article class="admin-stat-card stat-new">
        <div class="admin-stat-top">
            <span class="admin-stat-caption">PENGADUAN BARU</span>
            <span class="admin-stat-symbol">02</span>
        </div>

        <div class="admin-stat-main">
            <strong><?= number_format((int)$baru) ?></strong>
            <div class="admin-stat-icon">◷</div>
        </div>

        <div class="admin-stat-footer">
            <span>Menunggu penanganan</span>
            <span class="stat-arrow">↗</span>
        </div>
    </article>

    <article class="admin-stat-card stat-users">
        <div class="admin-stat-top">
            <span class="admin-stat-caption">SEDANG DIPROSES</span>
            <span class="admin-stat-symbol">03</span>
        </div>

        <div class="admin-stat-main">
            <strong><?= number_format((int)$diproses) ?></strong>
            <div class="admin-stat-icon">↻</div>
        </div>

        <div class="admin-stat-footer">
            <span>Dalam tahap penanganan</span>
            <span class="stat-arrow">↗</span>
        </div>
    </article>

    <article class="admin-stat-card stat-categories">
        <div class="admin-stat-top">
            <span class="admin-stat-caption">PENGADUAN SELESAI</span>
            <span class="admin-stat-symbol">04</span>
        </div>

        <div class="admin-stat-main">
            <strong><?= number_format((int)$selesai) ?></strong>
            <div class="admin-stat-icon">✓</div>
        </div>

        <div class="admin-stat-footer">
            <span>Penanganan telah selesai</span>
            <span class="stat-arrow">↗</span>
        </div>
    </article>

</section>

<!-- RECENT COMPLAINTS -->
<section class="admin-recent-panel">

    <div class="admin-panel-heading">

        <div class="admin-panel-title">
            <span class="section-overline">DAFTAR LAPORAN</span>
            <h2>Pengaduan Terbaru</h2>
            <p>Periksa laporan terbaru dan tindak lanjuti sesuai kebutuhan.</p>
        </div>

        <a href="complaints.php" class="admin-view-all">
            Kelola pengaduan
            <span>→</span>
        </a>

    </div>

    <div class="admin-table-wrap">

        <table class="admin-table">

            <thead>
                <tr>
                    <th>NO.</th>
                    <th>NOMOR PENGADUAN</th>
                    <th>IDENTITAS PELAPOR</th>
                    <th>KATEGORI</th>
                    <th>TANGGAL</th>
                    <th>STATUS</th>
                </tr>
            </thead>

            <tbody>

            <?php if (!$recent): ?>

                <tr>
                    <td colspan="6">
                        <div class="admin-empty-state">
                            <div class="empty-symbol">▤</div>
                            <strong>Belum ada pengaduan</strong>
                            <span>Pengaduan yang masuk akan muncul di halaman ini.</span>
                        </div>
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($recent as $index => $row): ?>

                    <tr>

                        <td>
                            <span class="admin-row-number">
                                <?= str_pad($index + 1, 2, '0', STR_PAD_LEFT) ?>
                            </span>
                        </td>

                        <td>
                            <strong class="complaint-number">
                                <?= e($row['nomor_pengaduan']) ?>
                            </strong>
                        </td>

                        <td>
                            <div class="reporter-cell">

                                <span class="reporter-avatar">
                                    <?= e(strtoupper(substr($row['nama'], 0, 1))) ?>
                                </span>

                                <strong><?= e($row['nama']) ?></strong>

                            </div>
                        </td>

                        <td>
                            <span class="category-text">
                                <?= e($row['nama_kategori']) ?>
                            </span>
                        </td>

                        <td>
                            <span class="date-text">
                                <?= date('d/m/Y', strtotime($row['tanggal'])) ?>
                            </span>
                        </td>

                        <td>
                            <span class="admin-status status-<?= strtolower($row['status']) ?>">
                                <span class="status-indicator"></span>
                                <?= e($row['status']) ?>
                            </span>
                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

    <div class="admin-panel-bottom">
        <span>MENAMPILKAN MAKSIMAL 5 PENGADUAN TERBARU</span>
        <span>SI-PENGADUAN · PETUGAS LAYANAN</span>
    </div>

</section>

<?php require '../includes/footer.php'; ?>

</body>
</html>
