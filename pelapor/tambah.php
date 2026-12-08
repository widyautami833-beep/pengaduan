
<?php
require_once '../config/auth.php';
require_once '../config/database.php';

wajibRole('pelapor');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_tambah_pengaduan'])) {
    $_SESSION['csrf_tambah_pengaduan'] = bin2hex(random_bytes(32));
}

function eTambah($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$pesanError = '';
$judul = '';
$isi = '';
$categoryId = '';

$idPelapor = (int) ($_SESSION['user_id'] ?? 0);

if ($idPelapor <= 0) {
    exit('Sesi pengguna tidak valid. Silakan login kembali.');
}

// Ambil kategori dari database
$stmt = $pdo->query(
    "SELECT id, nama_kategori FROM categories ORDER BY nama_kategori ASC"
);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Proses pengiriman pengaduan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_tambah_pengaduan'], $token)) {
        $pesanError = 'Sesi keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $judul = trim($_POST['judul'] ?? '');
        $isi = trim($_POST['isi'] ?? '');
        $categoryId = trim($_POST['category_id'] ?? '');

        if ($judul === '' || $isi === '' || $categoryId === '') {
            $pesanError = 'Semua kolom wajib diisi.';
        } elseif (mb_strlen($judul) > 150) {
            $pesanError = 'Judul pengaduan maksimal 150 karakter.';
        } elseif (mb_strlen($isi) < 10) {
            $pesanError = 'Isi pengaduan minimal 10 karakter.';
        } else {
            try {
                // Pastikan kategori tersedia
                $cekKategori = $pdo->prepare(
                    "SELECT id FROM categories WHERE id = ?"
                );
                $cekKategori->execute([(int) $categoryId]);

                if (!$cekKategori->fetchColumn()) {
                    $pesanError = 'Kategori yang dipilih tidak tersedia.';
                } else {
                    // Buat nomor pengaduan unik
                    $nomorPengaduan = 'PGD-' . date('Ymd') . '-' .
                        strtoupper(bin2hex(random_bytes(3)));

                    // Simpan pengaduan
                    $stmt = $pdo->prepare("
                        INSERT INTO complaints
                            (nomor_pengaduan, user_id, category_id, judul, isi, tanggal, status)
                        VALUES
                            (?, ?, ?, ?, ?, NOW(), 'Baru')
                    ");

                    $stmt->execute([
                        $nomorPengaduan,
                        $idPelapor,
                        (int) $categoryId,
                        $judul,
                        $isi
                    ]);

                    // Arahkan ke halaman riwayat
                    header(
                        'Location: riwayat.php?pesan=' .
                        urlencode('Pengaduan berhasil dikirim. Nomor pengaduan: ' . $nomorPengaduan)
                    );
                    exit;
                }
            } catch (PDOException $e) {
                $pesanError = 'Pengaduan gagal disimpan. Silakan coba kembali.';
            }
        }
    }
}

$pageTitle = 'Buat Pengaduan';
$activeMenu = 'tambah';

require_once '../includes/header.php';
?>

<div class="report-create-page">

    <div class="report-create-heading">
        <div>
            <span class="report-create-eyebrow">LAYANAN ASPIRASI SEKOLAH</span>
            <h1>Sampaikan Pengaduan</h1>
            <p>Sampaikan laporan atau kendala yang kamu temukan agar dapat ditindaklanjuti.</p>
        </div>

        <div class="report-create-mark">
            <span>03</span>
            <small>SUBMIT<br>YOUR REPORT</small>
        </div>
    </div>

    <div class="report-create-layout">

        <!-- Form Pengaduan -->
        <section class="report-create-panel">

            <div class="report-create-panel-heading">
                <div>
                    <span class="report-create-step">FORMULIR PENGADUAN</span>
                    <h2>Informasi Pengaduan</h2>
                    <p>Lengkapi informasi berikut dengan jelas dan benar.</p>
                </div>

                <div class="report-create-document-icon">▤</div>
            </div>

            <?php if ($pesanError !== ''): ?>
                <div class="report-create-alert">
                    <?= eTambah($pesanError) ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="report-create-form">

                <input type="hidden" name="csrf_token"
                    value="<?= eTambah($_SESSION['csrf_tambah_pengaduan']) ?>">

                <div class="report-create-field">
                    <label for="judul">
                        Judul Pengaduan
                        <span>*</span>
                    </label>

                    <input
                        type="text"
                        id="judul"
                        name="judul"
                        maxlength="150"
                        placeholder="Contoh: Kerusakan fasilitas ruang kelas"
                        value="<?= eTambah($judul) ?>"
                        required
                    >

                    <small>Gunakan judul singkat yang menggambarkan masalah.</small>
                </div>

                <div class="report-create-field">
                    <label for="category_id">
                        Kategori Pengaduan
                        <span>*</span>
                    </label>

                    <select id="category_id" name="category_id" required>
                        <option value="">Pilih kategori pengaduan</option>

                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= (int) $category['id'] ?>"
                                <?= (string) $categoryId === (string) $category['id'] ? 'selected' : '' ?>
                            >
                                <?= eTambah($category['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <?php if (count($categories) === 0): ?>
                        <small class="report-create-warning">
                            Belum ada kategori tersedia. Hubungi Admin untuk menambahkan kategori.
                        </small>
                    <?php else: ?>
                        <small>Pilih kategori yang paling sesuai dengan pengaduan.</small>
                    <?php endif; ?>
                </div>

                <div class="report-create-field">
                    <label for="isi">
                        Isi Pengaduan
                        <span>*</span>
                    </label>

                    <textarea
                        id="isi"
                        name="isi"
                        rows="7"
                        placeholder="Jelaskan masalah yang ingin disampaikan, termasuk lokasi dan informasi pendukung..."
                        required
                    ><?= eTambah($isi) ?></textarea>

                    <small>Jelaskan masalah secara jelas agar petugas lebih mudah menindaklanjuti.</small>
                </div>

                <div class="report-create-form-footer">
                    <span><strong>*</strong> Wajib diisi</span>

                    <div>
                        <a href="index.php" class="report-create-cancel">
                            Batal
                        </a>

                        <button
                            type="submit"
                            class="report-create-submit"
                            <?= count($categories) === 0 ? 'disabled' : '' ?>
                        >
                            Kirim Pengaduan
                            <span>→</span>
                        </button>
                    </div>
                </div>

            </form>
        </section>

        <!-- Informasi Samping -->
        <aside class="report-create-aside">

            <div class="report-create-info-card">
                <div class="report-create-info-icon">i</div>
                <span class="report-create-aside-label">PANDUAN PENGISIAN</span>
                <h3>Sebelum Mengirim</h3>
                <p>Pastikan informasi yang kamu sampaikan sudah jelas dan sesuai dengan kondisi sebenarnya.</p>

                <div class="report-create-guideline">
                    <span>01</span>
                    <div>
                        <strong>Judul yang jelas</strong>
                        <small>Gunakan judul yang mudah dipahami.</small>
                    </div>
                </div>

                <div class="report-create-guideline">
                    <span>02</span>
                    <div>
                        <strong>Kategori sesuai</strong>
                        <small>Pilih kategori berdasarkan jenis masalah.</small>
                    </div>
                </div>

                <div class="report-create-guideline">
                    <span>03</span>
                    <div>
                        <strong>Isi yang lengkap</strong>
                        <small>Ceritakan masalah dan lokasi kejadian.</small>
                    </div>
                </div>
            </div>

            <div class="report-create-status-card">
                <span class="report-create-status-label">INFORMASI STATUS</span>
                <h3>Bagaimana pengaduan diproses?</h3>

                <div class="report-create-status-item">
                    <span class="status-dot baru"></span>
                    <div>
                        <strong>Baru</strong>
                        <small>Pengaduan berhasil dikirim.</small>
                    </div>
                </div>

                <div class="report-create-status-item">
                    <span class="status-dot diproses"></span>
                    <div>
                        <strong>Diproses</strong>
                        <small>Pengaduan sedang ditangani petugas.</small>
                    </div>
                </div>

                <div class="report-create-status-item">
                    <span class="status-dot selesai"></span>
                    <div>
                        <strong>Selesai</strong>
                        <small>Pengaduan telah ditindaklanjuti.</small>
                    </div>
                </div>
            </div>

        </aside>

    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
