
<?php
require_once '../config/auth.php';
require_once '../config/database.php';

wajibRole('petugas');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_petugas_complaints'])) {
    $_SESSION['csrf_petugas_complaints'] = bin2hex(random_bytes(32));
}

function ePetugasComplaint($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirectPetugasComplaint($pesan, $tipe = 'success')
{
    header(
        'Location: complaints.php?pesan=' . urlencode($pesan) .
        '&tipe=' . urlencode($tipe)
    );
    exit;
}

// Proses perubahan status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_petugas_complaints'], $token)) {
        redirectPetugasComplaint('Sesi keamanan tidak valid. Silakan coba lagi.', 'error');
    }

    $id = (int) ($_POST['id'] ?? 0);
    $status = trim($_POST['status'] ?? '');

    $statusValid = ['Baru', 'Diproses', 'Selesai'];

    if ($id <= 0 || !in_array($status, $statusValid, true)) {
        redirectPetugasComplaint('Data perubahan status tidak valid.', 'error');
    }

    try {
        $cek = $pdo->prepare("SELECT id FROM complaints WHERE id = ?");
        $cek->execute([$id]);

        if (!$cek->fetchColumn()) {
            redirectPetugasComplaint('Data pengaduan tidak ditemukan.', 'error');
        }

        $update = $pdo->prepare(
            "UPDATE complaints SET status = ? WHERE id = ?"
        );
        $update->execute([$status, $id]);

        redirectPetugasComplaint('Status pengaduan berhasil diperbarui.');

    } catch (PDOException $e) {
        redirectPetugasComplaint('Gagal memperbarui status pengaduan.', 'error');
    }
}

// Filter
$cari = trim($_GET['cari'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$statusValid = ['Baru', 'Diproses', 'Selesai'];

if (!in_array($statusFilter, $statusValid, true)) {
    $statusFilter = '';
}

// Statistik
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

// Ambil seluruh pengaduan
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

$pesan = $_GET['pesan'] ?? '';
$tipe = $_GET['tipe'] ?? 'success';
?>

<div class="officer-complaint-page">

    <div class="officer-complaint-heading">
        <div>
            <span class="officer-complaint-eyebrow">PUSAT PENANGANAN LAPORAN</span>
            <h1>Data Pengaduan</h1>
            <p>Kelola dan tindak lanjuti pengaduan yang disampaikan oleh warga sekolah.</p>
        </div>

        <div class="officer-complaint-mark">
            <span>02</span>
            <small>OFFICER<br>WORKSPACE</small>
        </div>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="officer-complaint-alert <?= $tipe === 'error' ? 'error' : 'success' ?>">
            <?= ePetugasComplaint($pesan) ?>
        </div>
    <?php endif; ?>

    <div class="officer-complaint-stats">

        <div class="officer-complaint-stat">
            <span>Total Pengaduan</span>
            <strong><?= $totalPengaduan ?></strong>
            <small>Seluruh laporan masuk</small>
        </div>

        <div class="officer-complaint-stat">
            <span>Pengaduan Baru</span>
            <strong><?= $totalBaru ?></strong>
            <small>Menunggu penanganan</small>
        </div>

        <div class="officer-complaint-stat">
            <span>Sedang Diproses</span>
            <strong><?= $totalDiproses ?></strong>
            <small>Dalam penanganan</small>
        </div>

        <div class="officer-complaint-stat">
            <span>Pengaduan Selesai</span>
            <strong><?= $totalSelesai ?></strong>
            <small>Telah ditindaklanjuti</small>
        </div>

    </div>

    <div class="officer-complaint-panel">

        <div class="officer-complaint-panel-heading">
            <div>
                <h2>Daftar Pengaduan Masuk</h2>
                <p>Pilih pengaduan untuk melihat detail atau memperbarui statusnya.</p>
            </div>

            <span class="officer-complaint-total">
                <?= count($complaints) ?> data
            </span>
        </div>

        <form method="GET" class="officer-complaint-filter">

            <div class="officer-complaint-search">
                <span>⌕</span>
                <input
                    type="text"
                    name="cari"
                    placeholder="Cari nomor, judul, pelapor, atau kategori..."
                    value="<?= ePetugasComplaint($cari) ?>"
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

            <button type="submit">Terapkan</button>

            <?php if ($cari !== '' || $statusFilter !== ''): ?>
                <a href="complaints.php">Reset</a>
            <?php endif; ?>

        </form>

        <div class="officer-complaint-table-wrap">
            <table class="officer-complaint-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nomor Pengaduan</th>
                        <th>Informasi Pengaduan</th>
                        <th>Pelapor</th>
                        <th>Tanggal</th>
                        <th>Status Saat Ini</th>
                        <th>Ubah Status</th>
                        <th>Detail</th>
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
                                <span class="officer-complaint-number">
                                    <?= $index + 1 ?>
                                </span>
                            </td>

                            <td>
                                <strong class="officer-complaint-code">
                                    <?= ePetugasComplaint($nomor) ?>
                                </strong>
                            </td>

                            <td>
                                <div class="officer-complaint-info">
                                    <strong><?= ePetugasComplaint($complaint['judul']) ?></strong>
                                    <small><?= ePetugasComplaint($complaint['nama_kategori']) ?></small>
                                </div>
                            </td>

                            <td>
                                <div class="officer-complaint-reporter">
                                    <span>
                                        <?= strtoupper(substr($complaint['nama_pelapor'], 0, 1)) ?>
                                    </span>
                                    <strong><?= ePetugasComplaint($complaint['nama_pelapor']) ?></strong>
                                </div>
                            </td>

                            <td>
                                <span class="officer-complaint-date">
                                    <?= date('d/m/Y', strtotime($complaint['tanggal'])) ?>
                                </span>
                            </td>

                            <td>
                                <span class="officer-complaint-status <?= $statusClass ?>">
                                    <?= ePetugasComplaint($complaint['status']) ?>
                                </span>
                            </td>

                            <td>
                                <form method="POST" class="officer-status-form"
                                    onsubmit="return confirm('Simpan perubahan status pengaduan ini?')">

                                    <input type="hidden" name="csrf_token"
                                        value="<?= ePetugasComplaint($_SESSION['csrf_petugas_complaints']) ?>">

                                    <input type="hidden" name="id"
                                        value="<?= (int) $complaint['id'] ?>">

                                    <select name="status" aria-label="Pilih status pengaduan">
                                        <option value="Baru"
                                            <?= $complaint['status'] === 'Baru' ? 'selected' : '' ?>>
                                            Baru
                                        </option>

                                        <option value="Diproses"
                                            <?= $complaint['status'] === 'Diproses' ? 'selected' : '' ?>>
                                            Diproses
                                        </option>

                                        <option value="Selesai"
                                            <?= $complaint['status'] === 'Selesai' ? 'selected' : '' ?>>
                                            Selesai
                                        </option>
                                    </select>

                                    <button type="submit">Simpan</button>
                                </form>
                            </td>

                            <td>
                                <button
                                    type="button"
                                    class="officer-complaint-detail-button"
                                    data-nomor="<?= ePetugasComplaint($nomor) ?>"
                                    data-judul="<?= ePetugasComplaint($complaint['judul']) ?>"
                                    data-pelapor="<?= ePetugasComplaint($complaint['nama_pelapor']) ?>"
                                    data-kategori="<?= ePetugasComplaint($complaint['nama_kategori']) ?>"
                                    data-tanggal="<?= ePetugasComplaint(date('d/m/Y H:i', strtotime($complaint['tanggal']))) ?>"
                                    data-status="<?= ePetugasComplaint($complaint['status']) ?>"
                                    data-isi="<?= ePetugasComplaint($complaint['isi']) ?>"
                                    onclick="lihatDetailPetugas(this)"
                                >
                                    Detail
                                </button>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8">
                            <div class="officer-complaint-empty">
                                <span>▤</span>
                                <strong>Belum ada pengaduan</strong>
                                <p>
                                    <?= $cari !== '' || $statusFilter !== ''
                                        ? 'Tidak ditemukan pengaduan yang sesuai.'
                                        : 'Belum ada laporan pengaduan yang masuk.' ?>
                                </p>
                            </div>
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>
        </div>

        <div class="officer-complaint-footer">
            Menampilkan <?= count($complaints) ?> pengaduan
        </div>

    </div>
</div>

<!-- Modal Detail Pengaduan -->
<div class="officer-complaint-modal" id="officerComplaintModal">

    <div class="officer-complaint-modal-card">

        <div class="officer-complaint-modal-heading">
            <div>
                <span class="officer-complaint-eyebrow">RINCIAN LAPORAN</span>
                <h2>Detail Pengaduan</h2>
                <p>Informasi lengkap laporan dari pelapor.</p>
            </div>

            <button type="button" onclick="tutupDetailPetugas()">×</button>
        </div>

        <div class="officer-complaint-modal-code" id="petugasDetailNomor"></div>

        <div class="officer-complaint-detail-grid">

            <div>
                <small>Judul Pengaduan</small>
                <strong id="petugasDetailJudul"></strong>
            </div>

            <div>
                <small>Nama Pelapor</small>
                <strong id="petugasDetailPelapor"></strong>
            </div>

            <div>
                <small>Kategori</small>
                <strong id="petugasDetailKategori"></strong>
            </div>

            <div>
                <small>Tanggal Pengaduan</small>
                <strong id="petugasDetailTanggal"></strong>
            </div>

            <div>
                <small>Status Saat Ini</small>
                <strong id="petugasDetailStatus"></strong>
            </div>

        </div>

        <div class="officer-complaint-description">
            <small>Isi Pengaduan</small>
            <p id="petugasDetailIsi"></p>
        </div>

        <div class="officer-complaint-modal-footer">
            <button type="button" onclick="tutupDetailPetugas()">Tutup</button>
        </div>

    </div>

</div>

<script>
function lihatDetailPetugas(button) {
    const data = button.dataset;

    document.getElementById('petugasDetailNomor').textContent = data.nomor;
    document.getElementById('petugasDetailJudul').textContent = data.judul;
    document.getElementById('petugasDetailPelapor').textContent = data.pelapor;
    document.getElementById('petugasDetailKategori').textContent = data.kategori;
    document.getElementById('petugasDetailTanggal').textContent = data.tanggal;
    document.getElementById('petugasDetailStatus').textContent = data.status;
    document.getElementById('petugasDetailIsi').textContent = data.isi;

    document.getElementById('officerComplaintModal').classList.add('show');
}

function tutupDetailPetugas() {
    document.getElementById('officerComplaintModal').classList.remove('show');
}

document.getElementById('officerComplaintModal').addEventListener('click', function(event) {
    if (event.target === this) {
        tutupDetailPetugas();
    }
});

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        tutupDetailPetugas();
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
