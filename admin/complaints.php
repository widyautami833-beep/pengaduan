
<?php
require_once '../config/auth.php';
require_once '../config/database.php';

wajibRole('admin');

function ePengaduan($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Filter pencarian dan status
$cari = trim($_GET['cari'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$statusValid = ['Baru', 'Diproses', 'Selesai'];

if (!in_array($statusFilter, $statusValid, true)) {
    $statusFilter = '';
}

// Statistik pengaduan
$totalPengaduan = (int) $pdo->query(
    "SELECT COUNT(*) FROM complaints"
)->fetchColumn();

$totalBaru = (int) $pdo->query(
    "SELECT COUNT(*) FROM complaints WHERE status = 'Baru'"
)->fetchColumn();

$totalDiproses = (int) $pdo->query(
    "SELECT COUNT(*) FROM complaints WHERE status = 'Diproses'"
)->fetchColumn();

$totalSelesai = (int) $pdo->query(
    "SELECT COUNT(*) FROM complaints WHERE status = 'Selesai'"
)->fetchColumn();

// Ambil data pengaduan
$sql = "
    SELECT
        c.id,
        c.nomor_pengaduan,
        c.judul,
        c.isi,
        c.tanggal,
        c.status,
        u.nama AS nama_pelapor,
        cat.nama_kategori
    FROM complaints c
    INNER JOIN users u ON c.user_id = u.id
    INNER JOIN categories cat ON c.category_id = cat.id
    WHERE 1 = 1
";

$params = [];

if ($cari !== '') {
    $sql .= "
        AND (
            c.nomor_pengaduan LIKE ?
            OR c.judul LIKE ?
            OR u.nama LIKE ?
            OR cat.nama_kategori LIKE ?
        )
    ";

    $keyword = '%' . $cari . '%';

    $params[] = $keyword;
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
$complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Data Pengaduan';
$activeMenu = 'complaints';

require_once '../includes/header.php';
?>

<div class="complaint-page">

    <!-- Heading -->
    <div class="complaint-heading">
        <div>
            <span class="complaint-eyebrow">PUSAT MONITORING ADMINISTRASI</span>
            <h1>Data Pengaduan</h1>
            <p>Pantau dan lihat seluruh laporan pengaduan layanan sekolah.</p>
        </div>

        <div class="complaint-heading-mark">
            <span>01</span>
            <small>COMPLAINT<br>MANAGEMENT</small>
        </div>
    </div>

    <!-- Statistik -->
    <div class="complaint-stats">

        <div class="complaint-stat-card">
            <div class="complaint-stat-top">
                <span>Total Pengaduan</span>
                <span class="complaint-stat-icon">▤</span>
            </div>
            <strong><?= $totalPengaduan ?></strong>
            <small>Seluruh laporan masuk</small>
        </div>

        <div class="complaint-stat-card">
            <div class="complaint-stat-top">
                <span>Pengaduan Baru</span>
                <span class="complaint-stat-icon new">◷</span>
            </div>
            <strong><?= $totalBaru ?></strong>
            <small>Menunggu penanganan</small>
        </div>

        <div class="complaint-stat-card">
            <div class="complaint-stat-top">
                <span>Sedang Diproses</span>
                <span class="complaint-stat-icon process">◈</span>
            </div>
            <strong><?= $totalDiproses ?></strong>
            <small>Dalam penanganan petugas</small>
        </div>

        <div class="complaint-stat-card">
            <div class="complaint-stat-top">
                <span>Selesai</span>
                <span class="complaint-stat-icon done">✓</span>
            </div>
            <strong><?= $totalSelesai ?></strong>
            <small>Pengaduan telah diselesaikan</small>
        </div>

    </div>

    <!-- Tabel -->
    <div class="complaint-panel">

        <div class="complaint-panel-heading">
            <div>
                <h2>Seluruh Pengaduan</h2>
                <p>Informasi laporan yang telah disampaikan oleh pelapor.</p>
            </div>

            <div class="complaint-total-label">
                <?= count($complaints) ?> data ditemukan
            </div>
        </div>

        <!-- Filter -->
        <form method="GET" class="complaint-filter">

            <div class="complaint-search-box">
                <span>⌕</span>
                <input
                    type="text"
                    name="cari"
                    placeholder="Cari nomor, judul, pelapor, atau kategori..."
                    value="<?= ePengaduan($cari) ?>"
                >
            </div>

            <select name="status">
                <option value="">Semua Status</option>
                <option value="Baru" <?= $statusFilter === 'Baru' ? 'selected' : '' ?>>
                    Baru
                </option>
                <option value="Diproses" <?= $statusFilter === 'Diproses' ? 'selected' : '' ?>>
                    Diproses
                </option>
                <option value="Selesai" <?= $statusFilter === 'Selesai' ? 'selected' : '' ?>>
                    Selesai
                </option>
            </select>

            <button type="submit" class="complaint-filter-button">
                Terapkan
            </button>

            <?php if ($cari !== '' || $statusFilter !== ''): ?>
                <a href="complaints.php" class="complaint-reset-button">
                    Reset
                </a>
            <?php endif; ?>

        </form>

        <!-- Tabel Data -->
        <div class="complaint-table-wrap">
            <table class="complaint-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nomor Pengaduan</th>
                        <th>Informasi Pengaduan</th>
                        <th>Pelapor</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($complaints) > 0): ?>

                        <?php foreach ($complaints as $index => $complaint): ?>

                            <?php
                            $statusClass = match ($complaint['status']) {
                                'Baru' => 'baru',
                                'Diproses' => 'diproses',
                                'Selesai' => 'selesai',
                                default => 'lainnya'
                            };

                            $nomor = $complaint['nomor_pengaduan']
                                ?: 'PGD-' . str_pad($complaint['id'], 5, '0', STR_PAD_LEFT);
                            ?>

                            <tr>
                                <td>
                                    <span class="complaint-row-number">
                                        <?= $index + 1 ?>
                                    </span>
                                </td>

                                <td>
                                    <strong class="complaint-code">
                                        <?= ePengaduan($nomor) ?>
                                    </strong>
                                </td>

                                <td>
                                    <div class="complaint-info-cell">
                                        <strong>
                                            <?= ePengaduan($complaint['judul']) ?>
                                        </strong>
                                        <small>
                                            <?= ePengaduan($complaint['nama_kategori']) ?>
                                        </small>
                                    </div>
                                </td>

                                <td>
                                    <div class="complaint-reporter">
                                        <span>
                                            <?= strtoupper(substr($complaint['nama_pelapor'], 0, 1)) ?>
                                        </span>
                                        <strong>
                                            <?= ePengaduan($complaint['nama_pelapor']) ?>
                                        </strong>
                                    </div>
                                </td>

                                <td>
                                    <span class="complaint-date">
                                        <?= date('d/m/Y', strtotime($complaint['tanggal'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="complaint-status <?= $statusClass ?>">
                                        <?= ePengaduan($complaint['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <button
                                        type="button"
                                        class="complaint-detail-button"
                                        data-nomor="<?= ePengaduan($nomor) ?>"
                                        data-judul="<?= ePengaduan($complaint['judul']) ?>"
                                        data-pelapor="<?= ePengaduan($complaint['nama_pelapor']) ?>"
                                        data-kategori="<?= ePengaduan($complaint['nama_kategori']) ?>"
                                        data-tanggal="<?= ePengaduan(date('d/m/Y H:i', strtotime($complaint['tanggal']))) ?>"
                                        data-status="<?= ePengaduan($complaint['status']) ?>"
                                        data-isi="<?= ePengaduan($complaint['isi']) ?>"
                                        onclick="lihatDetail(this)"
                                    >
                                        Lihat Detail
                                    </button>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7">
                                <div class="complaint-empty">
                                    <span>▤</span>
                                    <strong>Belum ada data pengaduan</strong>
                                    <p>
                                        <?= $cari !== '' || $statusFilter !== ''
                                            ? 'Tidak ditemukan pengaduan yang sesuai dengan pencarian.'
                                            : 'Belum ada laporan pengaduan yang masuk ke sistem.' ?>
                                    </p>
                                </div>
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>
        </div>

        <div class="complaint-table-footer">
            Menampilkan <?= count($complaints) ?> pengaduan
        </div>

    </div>

</div>

<!-- Modal Detail -->
<div class="complaint-modal" id="complaintModal">

    <div class="complaint-modal-card">

        <div class="complaint-modal-heading">
            <div>
                <span class="complaint-eyebrow">RINCIAN LAPORAN</span>
                <h2>Detail Pengaduan</h2>
                <p>Informasi lengkap pengaduan yang dipilih.</p>
            </div>

            <button type="button" onclick="tutupDetail()"
                    class="complaint-modal-close">×</button>
        </div>

        <div class="complaint-detail-code" id="detailNomor"></div>

        <div class="complaint-detail-grid">

            <div>
                <small>Judul Pengaduan</small>
                <strong id="detailJudul"></strong>
            </div>

            <div>
                <small>Nama Pelapor</small>
                <strong id="detailPelapor"></strong>
            </div>

            <div>
                <small>Kategori</small>
                <strong id="detailKategori"></strong>
            </div>

            <div>
                <small>Tanggal Pengaduan</small>
                <strong id="detailTanggal"></strong>
            </div>

            <div>
                <small>Status</small>
                <strong id="detailStatus"></strong>
            </div>

        </div>

        <div class="complaint-detail-description">
            <small>Isi Pengaduan</small>
            <p id="detailIsi"></p>
        </div>

        <div class="complaint-modal-footer">
            <button type="button" onclick="tutupDetail()">
                Tutup
            </button>
        </div>

    </div>

</div>

<script>
function lihatDetail(button) {
    const data = button.dataset;

    document.getElementById('detailNomor').textContent = data.nomor;
    document.getElementById('detailJudul').textContent = data.judul;
    document.getElementById('detailPelapor').textContent = data.pelapor;
    document.getElementById('detailKategori').textContent = data.kategori;
    document.getElementById('detailTanggal').textContent = data.tanggal;
    document.getElementById('detailStatus').textContent = data.status;
    document.getElementById('detailIsi').textContent = data.isi;

    document.getElementById('complaintModal').classList.add('show');
}

function tutupDetail() {
    document.getElementById('complaintModal').classList.remove('show');
}

document.getElementById('complaintModal').addEventListener('click', function(event) {
    if (event.target === this) {
        tutupDetail();
    }
});

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        tutupDetail();
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
