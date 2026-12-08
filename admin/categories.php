
<?php
require_once '../config/auth.php';
require_once '../config/database.php';

wajibRole('admin');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_categories'])) {
    $_SESSION['csrf_categories'] = bin2hex(random_bytes(32));
}

function eKategori($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function kembaliKategori($pesan, $tipe = 'success')
{
    header('Location: categories.php?pesan=' . urlencode($pesan) . '&tipe=' . urlencode($tipe));
    exit;
}

// Proses tambah, edit, dan hapus
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_categories'], $token)) {
        kembaliKategori('Sesi keamanan tidak valid. Silakan coba lagi.', 'error');
    }

    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'tambah' || $aksi === 'edit') {
            $id = (int) ($_POST['id'] ?? 0);
            $nama = trim($_POST['nama_kategori'] ?? '');

            if ($nama === '') {
                kembaliKategori('Nama kategori wajib diisi.', 'error');
            }

            if (mb_strlen($nama) > 100) {
                kembaliKategori('Nama kategori maksimal 100 karakter.', 'error');
            }

            // Cek nama kategori agar tidak duplikat
            if ($aksi === 'tambah') {
                $cek = $pdo->prepare(
                    "SELECT COUNT(*) FROM categories WHERE nama_kategori = ?"
                );
                $cek->execute([$nama]);
            } else {
                $cek = $pdo->prepare(
                    "SELECT COUNT(*) FROM categories
                     WHERE nama_kategori = ? AND id != ?"
                );
                $cek->execute([$nama, $id]);
            }

            if ((int) $cek->fetchColumn() > 0) {
                kembaliKategori('Nama kategori tersebut sudah digunakan.', 'error');
            }

            if ($aksi === 'tambah') {
                $stmt = $pdo->prepare(
                    "INSERT INTO categories (nama_kategori) VALUES (?)"
                );
                $stmt->execute([$nama]);

                kembaliKategori('Kategori berhasil ditambahkan.');
            }

            if ($id <= 0) {
                kembaliKategori('Data kategori tidak valid.', 'error');
            }

            $stmt = $pdo->prepare(
                "UPDATE categories SET nama_kategori = ? WHERE id = ?"
            );
            $stmt->execute([$nama, $id]);

            kembaliKategori('Kategori berhasil diperbarui.');
        }

        if ($aksi === 'hapus') {
            $id = (int) ($_POST['id'] ?? 0);

            if ($id <= 0) {
                kembaliKategori('Data kategori tidak valid.', 'error');
            }

            // Kategori tidak boleh dihapus jika sudah digunakan
            $cek = $pdo->prepare(
                "SELECT COUNT(*) FROM complaints WHERE category_id = ?"
            );
            $cek->execute([$id]);

            if ((int) $cek->fetchColumn() > 0) {
                kembaliKategori(
                    'Kategori tidak dapat dihapus karena sudah digunakan pada data pengaduan.',
                    'error'
                );
            }

            $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);

            kembaliKategori('Kategori berhasil dihapus.');
        }

        kembaliKategori('Aksi tidak dikenali.', 'error');

    } catch (PDOException $e) {
        kembaliKategori('Terjadi kesalahan saat menyimpan data kategori.', 'error');
    }
}

// Pencarian
$cari = trim($_GET['cari'] ?? '');

$sql = "
    SELECT
        c.id,
        c.nama_kategori,
        COUNT(cp.id) AS jumlah_pengaduan
    FROM categories c
    LEFT JOIN complaints cp ON cp.category_id = c.id
";

$params = [];

if ($cari !== '') {
    $sql .= " WHERE c.nama_kategori LIKE ?";
    $params[] = '%' . $cari . '%';
}

$sql .= "
    GROUP BY c.id, c.nama_kategori
    ORDER BY c.id DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistik
$totalKategori = (int) $pdo->query(
    "SELECT COUNT(*) FROM categories"
)->fetchColumn();

$totalDigunakan = (int) $pdo->query(
    "SELECT COUNT(DISTINCT category_id)
     FROM complaints
     WHERE category_id IS NOT NULL"
)->fetchColumn();

$totalPengaduan = (int) $pdo->query(
    "SELECT COUNT(*) FROM complaints"
)->fetchColumn();

$pageTitle = 'Data Kategori';
$activeMenu = 'categories';

require_once '../includes/header.php';

$pesan = $_GET['pesan'] ?? '';
$tipe = $_GET['tipe'] ?? 'success';
?>

<div class="category-page">

    <div class="category-heading">
        <div>
            <span class="category-eyebrow">ADMINISTRASI SISTEM</span>
            <h1>Data Kategori</h1>
            <p>Kelola kategori untuk mengelompokkan pengaduan layanan sekolah.</p>
        </div>

        <button type="button" class="category-add-button"
                onclick="bukaFormTambah()">
            <span>＋</span> Tambah Kategori
        </button>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="category-alert <?= $tipe === 'error' ? 'error' : 'success' ?>">
            <?= eKategori($pesan) ?>
        </div>
    <?php endif; ?>

    <div class="category-stats">
        <div class="category-stat-card">
            <div class="category-stat-icon">▤</div>
            <div>
                <span>Total Kategori</span>
                <strong><?= $totalKategori ?></strong>
                <small>Seluruh kategori tersimpan</small>
            </div>
        </div>

        <div class="category-stat-card">
            <div class="category-stat-icon rose">◈</div>
            <div>
                <span>Kategori Digunakan</span>
                <strong><?= $totalDigunakan ?></strong>
                <small>Kategori yang memiliki pengaduan</small>
            </div>
        </div>

        <div class="category-stat-card">
            <div class="category-stat-icon gold">▧</div>
            <div>
                <span>Total Pengaduan</span>
                <strong><?= $totalPengaduan ?></strong>
                <small>Seluruh laporan yang masuk</small>
            </div>
        </div>
    </div>

    <div class="category-panel">

        <div class="category-panel-heading">
            <div>
                <h2>Daftar Kategori Pengaduan</h2>
                <p>Daftar kategori yang digunakan dalam sistem.</p>
            </div>

            <form method="GET" class="category-search">
                <input type="text" name="cari"
                       placeholder="Cari nama kategori..."
                       value="<?= eKategori($cari) ?>">
                <button type="submit">Cari</button>

                <?php if ($cari !== ''): ?>
                    <a href="categories.php">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="category-table-wrap">
            <table class="category-table">
                <thead>
                    <tr>
                        <th width="75">No.</th>
                        <th>Nama Kategori</th>
                        <th width="190">Jumlah Pengaduan</th>
                        <th width="170">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($categories) > 0): ?>
                        <?php foreach ($categories as $index => $category): ?>
                            <tr>
                                <td>
                                    <span class="category-number">
                                        <?= $index + 1 ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="category-name-cell">
                                        <span class="category-row-icon">▤</span>
                                        <strong>
                                            <?= eKategori($category['nama_kategori']) ?>
                                        </strong>
                                    </div>
                                </td>

                                <td>
                                    <span class="category-count">
                                        <?= (int) $category['jumlah_pengaduan'] ?>
                                        pengaduan
                                    </span>
                                </td>

                                <td>
                                    <div class="category-actions">
                                        <button type="button"
                                            class="category-edit-button"
                                            onclick='bukaFormEdit(
                                                <?= (int) $category["id"] ?>,
                                                <?= json_encode($category["nama_kategori"], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>
                                            )'>
                                            Edit
                                        </button>

                                        <form method="POST"
                                              onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">
                                            <input type="hidden" name="csrf_token"
                                                value="<?= eKategori($_SESSION['csrf_categories']) ?>">
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id"
                                                value="<?= (int) $category['id'] ?>">

                                            <button type="submit"
                                                class="category-delete-button">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4">
                                <div class="category-empty">
                                    <span>▤</span>
                                    <strong>Belum ada kategori</strong>
                                    <p>
                                        <?= $cari !== ''
                                            ? 'Kategori yang dicari tidak ditemukan.'
                                            : 'Silakan tambahkan kategori pengaduan pertama.' ?>
                                    </p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="category-table-footer">
            Menampilkan <?= count($categories) ?> kategori
        </div>
    </div>
</div>

<!-- Modal Form Kategori -->
<div class="category-modal" id="categoryModal">
    <div class="category-modal-card">
        <div class="category-modal-heading">
            <div>
                <span class="category-eyebrow">PENGELOLAAN DATA</span>
                <h2 id="categoryModalTitle">Tambah Kategori</h2>
                <p id="categoryModalDescription">
                    Masukkan nama kategori pengaduan baru.
                </p>
            </div>

            <button type="button" class="category-modal-close"
                    onclick="tutupForm()">×</button>
        </div>

        <form method="POST">
            <input type="hidden" name="csrf_token"
                value="<?= eKategori($_SESSION['csrf_categories']) ?>">
            <input type="hidden" name="aksi" id="categoryAction" value="tambah">
            <input type="hidden" name="id" id="categoryId">

            <label for="namaKategori">Nama Kategori</label>
            <input type="text" name="nama_kategori" id="namaKategori"
                   maxlength="100" placeholder="Contoh: Sarana dan Prasarana"
                   required>

            <div class="category-modal-actions">
                <button type="button" class="category-cancel-button"
                        onclick="tutupForm()">Batal</button>
                <button type="submit" class="category-save-button">
                    Simpan Kategori
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const categoryModal = document.getElementById('categoryModal');

function bukaFormTambah() {
    document.getElementById('categoryModalTitle').textContent = 'Tambah Kategori';
    document.getElementById('categoryModalDescription').textContent =
        'Masukkan nama kategori pengaduan baru.';
    document.getElementById('categoryAction').value = 'tambah';
    document.getElementById('categoryId').value = '';
    document.getElementById('namaKategori').value = '';
    categoryModal.classList.add('show');
    document.getElementById('namaKategori').focus();
}

function bukaFormEdit(id, nama) {
    document.getElementById('categoryModalTitle').textContent = 'Edit Kategori';
    document.getElementById('categoryModalDescription').textContent =
        'Perbarui nama kategori pengaduan.';
    document.getElementById('categoryAction').value = 'edit';
    document.getElementById('categoryId').value = id;
    document.getElementById('namaKategori').value = nama;
    categoryModal.classList.add('show');
    document.getElementById('namaKategori').focus();
}

function tutupForm() {
    categoryModal.classList.remove('show');
}

categoryModal.addEventListener('click', function(event) {
    if (event.target === categoryModal) {
        tutupForm();
    }
});

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        tutupForm();
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
