
<?php
require_once '../config/auth.php';
require_once '../config/database.php';

wajibRole('pelapor');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function eRiwayat($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$idPelapor = (int) ($_SESSION['user_id'] ?? 0);

// Filter pencarian dan status
$cari = trim($_GET['cari'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$statusValid = ['Baru', 'Diproses', 'Selesai'];

if (!in_array($statusFilter, $statusValid, true)) {
    $statusFilter = '';
}

// Statistik pengaduan milik pelapor
$stmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'Baru') AS baru,
        SUM(status = 'Diproses') AS diproses,
        SUM(status = 'Selesai') AS selesai
    FROM complaints
    WHERE user_id = ?
");
$stmt->execute([$idPelapor]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Query riwayat
$sql = "
    SELECT
        c.id,
        c.nomor_pengaduan,
        c.judul,
        c.isi,
        c.tanggal,
        c.status,
        cat.nama_kategori
    FROM complaints c
    INNER JOIN categories cat ON c.category_id = cat.id
    WHERE c.user_id = ?
";

$params = [$idPelapor];

if ($cari !== '') {
    $sql .= " AND (
        c.nomor_pengaduan LIKE ?
        OR c.judul LIKE ?
        OR cat.nama_kategori LIKE ?
    )";

    $keyword = "%{$cari}%";
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

if ($statusFilter !== '') {
    $sql .= " AND c.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY c.tanggal DESC, c.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$riwayat = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Riwayat Pengaduan';
$activeMenu = 'riwayat';

require_once '../includes/header.php';
?>

<div class="history-page">

    <section class="history-heading">
        <div>
            <span class="history-eyebrow">PUSAT PELAPORAN</span>
            <h1>Riwayat Pengaduan</h1>
            <p>Pantau perkembangan seluruh pengaduan yang telah Anda sampaikan.</p>
        </div>

        <a href="tambah.php" class="history-create-button">
            <span>＋</span> Buat Pengaduan
        </a>
    </section>

    <section class="history-stats">
        <div class="history-stat-card">
            <div class="history-stat-icon">▤</div>
            <div>
                <span>Total Pengaduan</span>
                <strong><?= (int) ($stats['total'] ?? 0) ?></strong>
            </div>
        </div>

        <div class="history-stat-card">
            <div class="history-stat-icon">◷</div>
            <div>
                <span>Pengaduan Baru</span>
                <strong><?= (int) ($stats['baru'] ?? 0) ?></strong>
            </div>
        </div>

        <div class="history-stat-card">
            <div class="history-stat-icon">↻</div>
            <div>
                <span>Sedang Diproses</span>
                <strong><?= (int) ($stats['diproses'] ?? 0) ?></strong>
            </div>
        </div>

        <div class="history-stat-card">
            <div class="history-stat-icon">✓</div>
            <div>
                <span>Selesai</span>
                <strong><?= (int) ($stats['selesai'] ?? 0) ?></strong>
            </div>
        </div>
    </section>

    <section class="history-panel">

        <div class="history-panel-heading">
            <div>
                <h2>Daftar Pengaduan</h2>
                <p>Seluruh laporan yang tercatat atas akun Anda.</p>
            </div>

            <span class="history-total">
                <?= count($riwayat) ?> data ditemukan
            </span>
        </div>

        <form method="GET" class="history-filter">
            <div class="history-search">
                <span>⌕</span>
                <input
                    type="text"
                    name="cari"
                    placeholder="Cari nomor, judul, atau kategori..."
                    value="<?= eRiwayat($cari) ?>"
                >
            </div>

            <select name="status">
                <option value="">Semua Status</option>
                <?php foreach ($statusValid as $status): ?>
                    <option
                        value="<?= eRiwayat($status) ?>"
                        <?= $statusFilter === $status ? 'selected' : '' ?>
                    >
                        <?= eRiwayat($status) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="history-filter-button">
                Terapkan
            </button>

            <?php if ($cari !== '' || $statusFilter !== ''): ?>
                <a href="riwayat.php" class="history-reset-button">
                    Reset
                </a>
            <?php endif; ?>
        </form>

        <?php if (count($riwayat) > 0): ?>

            <div class="history-table-wrap">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Nomor Pengaduan</th>
                            <th>Pengaduan</th>
                            <th>Kategori</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Detail</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($riwayat as $item): ?>
                            <?php
                            $statusClass = match ($item['status']) {
                                'Baru' => 'history-status-new',
                                'Diproses' => 'history-status-process',
                                'Selesai' => 'history-status-done',
                                default => 'history-status-new'
                            };
                            ?>

                            <tr>
                                <td>
                                    <span class="history-number">
                                        <?= eRiwayat($item['nomor_pengaduan']) ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="history-complaint-title">
                                        <?= eRiwayat($item['judul']) ?>
                                    </div>
                                    <div class="history-complaint-preview">
                                        <?= eRiwayat(mb_strimwidth($item['isi'], 0, 65, '...')) ?>
                                    </div>
                                </td>

                                <td>
                                    <?= eRiwayat($item['nama_kategori']) ?>
                                </td>

                                <td>
                                    <?= date('d M Y', strtotime($item['tanggal'])) ?>
                                </td>

                                <td>
                                    <span class="history-status <?= $statusClass ?>">
                                        <?= eRiwayat($item['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <button
                                        type="button"
                                        class="history-detail-button"
                                        data-number="<?= eRiwayat($item['nomor_pengaduan']) ?>"
                                        data-title="<?= eRiwayat($item['judul']) ?>"
                                        data-category="<?= eRiwayat($item['nama_kategori']) ?>"
                                        data-date="<?= date('d M Y, H:i', strtotime($item['tanggal'])) ?>"
                                        data-status="<?= eRiwayat($item['status']) ?>"
                                        data-content="<?= eRiwayat($item['isi']) ?>"
                                        onclick="showHistoryDetail(this)"
                                    >
                                        Lihat Detail
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="history-empty">
                <div class="history-empty-icon">▤</div>
                <h3>Belum Ada Pengaduan</h3>

                <?php if ($cari !== '' || $statusFilter !== ''): ?>
                    <p>Tidak ada pengaduan yang sesuai dengan pencarian atau filter.</p>
                    <a href="riwayat.php">Hapus Filter</a>
                <?php else: ?>
                    <p>Pengaduan yang Anda buat nantinya akan muncul di halaman ini.</p>
                    <a href="tambah.php">Buat Pengaduan Pertama</a>
                <?php endif; ?>
            </div>

        <?php endif; ?>

    </section>
</div>

<!-- Modal Detail -->
<div class="history-modal" id="historyModal">
    <div class="history-modal-content">
        <div class="history-modal-header">
            <div>
                <span>INFORMASI PENGADUAN</span>
                <h2>Detail Pengaduan</h2>
            </div>

            <button type="button" onclick="closeHistoryDetail()">×</button>
        </div>

        <div class="history-modal-body">
            <div class="history-detail-number" id="detailNumber"></div>

            <div class="history-detail-grid">
                <div>
                    <span>Judul Pengaduan</span>
                    <strong id="detailTitle"></strong>
                </div>

                <div>
                    <span>Kategori</span>
                    <strong id="detailCategory"></strong>
                </div>

                <div>
                    <span>Tanggal Pengaduan</span>
                    <strong id="detailDate"></strong>
                </div>

                <div>
                    <span>Status</span>
                    <strong id="detailStatus"></strong>
                </div>
            </div>

            <div class="history-detail-description">
                <span>Isi Pengaduan</span>
                <p id="detailContent"></p>
            </div>
        </div>

        <div class="history-modal-footer">
            <button type="button" onclick="closeHistoryDetail()">Tutup</button>
        </div>
    </div>
</div>

<script>
function showHistoryDetail(button) {
    document.getElementById('detailNumber').textContent = button.dataset.number;
    document.getElementById('detailTitle').textContent = button.dataset.title;
    document.getElementById('detailCategory').textContent = button.dataset.category;
    document.getElementById('detailDate').textContent = button.dataset.date;
    document.getElementById('detailStatus').textContent = button.dataset.status;
    document.getElementById('detailContent').textContent = button.dataset.content;

    document.getElementById('historyModal').classList.add('show');
}

function closeHistoryDetail() {
    document.getElementById('historyModal').classList.remove('show');
}

document.getElementById('historyModal').addEventListener('click', function(event) {
    if (event.target === this) {
        closeHistoryDetail();
    }
});

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeHistoryDetail();
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
