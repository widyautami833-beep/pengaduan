
<?php
require_once '../config/auth.php';
require_once '../config/database.php';

wajibRole('admin');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* TOKEN KEAMANAN FORM */
if (empty($_SESSION['csrf_users'])) {
    $_SESSION['csrf_users'] = bin2hex(random_bytes(32));
}

function eUsers($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$pesan = '';
$jenisPesan = 'success';

$roleValid = ['admin', 'petugas', 'pelapor'];
$idAdminLogin = (int)($_SESSION['user_id'] ?? 0);

/* PROSES FORM */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_users'], $_POST['csrf_token'])
    ) {
        die('Permintaan tidak valid. Silakan muat ulang halaman.');
    }

    $aksi = $_POST['aksi'] ?? '';

    /* TAMBAH PENGGUNA */
    if ($aksi === 'tambah') {
        $nama = trim($_POST['nama'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? '';

        if ($nama === '' || $username === '' || $password === '' || !in_array($role, $roleValid, true)) {
            $pesan = 'Semua data wajib diisi dengan benar.';
            $jenisPesan = 'error';
        } elseif (strlen($password) < 6) {
            $pesan = 'Password minimal 6 karakter.';
            $jenisPesan = 'error';
        } else {
            $cek = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
            $cek->execute([$username]);

            if ($cek->fetchColumn() > 0) {
                $pesan = 'Username sudah digunakan. Silakan gunakan username lain.';
                $jenisPesan = 'error';
            } else {
                $hashPassword = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("
                    INSERT INTO users (nama, username, password, role)
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->execute([$nama, $username, $hashPassword, $role]);

                header('Location: users.php?pesan=tambah');
                exit;
            }
        }
    }

    /* EDIT PENGGUNA */
    elseif ($aksi === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $nama = trim($_POST['nama'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? '';

        if ($id <= 0 || $nama === '' || $username === '' || !in_array($role, $roleValid, true)) {
            $pesan = 'Data pengguna tidak valid.';
            $jenisPesan = 'error';
        } elseif ($id === $idAdminLogin && $role !== 'admin') {
            $pesan = 'Role akun yang sedang digunakan tidak dapat diubah dari Admin.';
            $jenisPesan = 'error';
        } elseif ($password !== '' && strlen($password) < 6) {
            $pesan = 'Password baru minimal 6 karakter.';
            $jenisPesan = 'error';
        } else {
            $cek = $pdo->prepare("
                SELECT COUNT(*) FROM users
                WHERE username = ? AND id != ?
            ");
            $cek->execute([$username, $id]);

            if ($cek->fetchColumn() > 0) {
                $pesan = 'Username sudah digunakan oleh pengguna lain.';
                $jenisPesan = 'error';
            } else {
                if ($password !== '') {
                    $hashPassword = password_hash($password, PASSWORD_DEFAULT);

                    $stmt = $pdo->prepare("
                        UPDATE users
                        SET nama = ?, username = ?, password = ?, role = ?
                        WHERE id = ?
                    ");

                    $stmt->execute([$nama, $username, $hashPassword, $role, $id]);
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE users
                        SET nama = ?, username = ?, role = ?
                        WHERE id = ?
                    ");

                    $stmt->execute([$nama, $username, $role, $id]);
                }

                header('Location: users.php?pesan=edit');
                exit;
            }
        }
    }

    /* HAPUS PENGGUNA */
    elseif ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);

        if ($id <= 0) {
            $pesan = 'ID pengguna tidak valid.';
            $jenisPesan = 'error';
        } elseif ($id === $idAdminLogin) {
            $pesan = 'Akun yang sedang digunakan tidak dapat dihapus.';
            $jenisPesan = 'error';
        } else {
            $cek = $pdo->prepare("SELECT id FROM users WHERE id = ?");
            $cek->execute([$id]);

            if (!$cek->fetch()) {
                $pesan = 'Pengguna tidak ditemukan.';
                $jenisPesan = 'error';
            } else {
                $cekPengaduan = $pdo->prepare("
                    SELECT COUNT(*) FROM complaints WHERE user_id = ?
                ");
                $cekPengaduan->execute([$id]);

                if ($cekPengaduan->fetchColumn() > 0) {
                    $pesan = 'Pengguna tidak dapat dihapus karena masih memiliki riwayat pengaduan.';
                    $jenisPesan = 'error';
                } else {
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$id]);

                    header('Location: users.php?pesan=hapus');
                    exit;
                }
            }
        }
    }
}

/* PESAN SETELAH REDIRECT */
if (isset($_GET['pesan'])) {
    $daftarPesan = [
        'tambah' => 'Pengguna berhasil ditambahkan.',
        'edit' => 'Data pengguna berhasil diperbarui.',
        'hapus' => 'Pengguna berhasil dihapus.'
    ];

    if (isset($daftarPesan[$_GET['pesan']])) {
        $pesan = $daftarPesan[$_GET['pesan']];
        $jenisPesan = 'success';
    }
}

/* DATA EDIT */
$editData = null;

if (isset($_GET['edit'])) {
    $idEdit = (int)$_GET['edit'];

    $stmt = $pdo->prepare("SELECT id, nama, username, role FROM users WHERE id = ?");
    $stmt->execute([$idEdit]);
    $editData = $stmt->fetch();

    if (!$editData) {
        $pesan = 'Data pengguna yang ingin diedit tidak ditemukan.';
        $jenisPesan = 'error';
    }
}

/* PENCARIAN DAN FILTER */
$keyword = trim($_GET['cari'] ?? '');
$filterRole = $_GET['role'] ?? '';

$sql = "SELECT id, nama, username, role FROM users WHERE 1=1";
$params = [];

if ($keyword !== '') {
    $sql .= " AND (nama LIKE ? OR username LIKE ?)";
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
}

if (in_array($filterRole, $roleValid, true)) {
    $sql .= " AND role = ?";
    $params[] = $filterRole;
}

$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

/* RINGKASAN */
$totalPengguna = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalAdmin = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
$totalPetugas = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='petugas'")->fetchColumn();
$totalPelapor = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='pelapor'")->fetchColumn();

$pageTitle = 'Data Pengguna';
$activeMenu = 'users';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= eUsers($pageTitle) ?> | SI-Pengaduan</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php require '../includes/header.php'; ?>

<div class="users-page">

    <div class="users-heading">
        <div>
            <span class="users-eyebrow">PENGELOLAAN SISTEM</span>
            <h1>Data Pengguna</h1>
            <p>Kelola akun dan hak akses pengguna SI-Pengaduan.</p>
        </div>

        <a href="users.php#form-pengguna" class="users-add-button">
            <span>＋</span> Tambah Pengguna
        </a>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="users-alert <?= $jenisPesan === 'error' ? 'users-alert-error' : 'users-alert-success' ?>">
            <span><?= $jenisPesan === 'error' ? '!' : '✓' ?></span>
            <?= eUsers($pesan) ?>
        </div>
    <?php endif; ?>

    <div class="users-summary">
        <div class="users-summary-card">
            <span class="users-summary-label">Total Pengguna</span>
            <strong><?= $totalPengguna ?></strong>
            <small>Seluruh akun terdaftar</small>
        </div>

        <div class="users-summary-card">
            <span class="users-summary-label">Administrator</span>
            <strong><?= $totalAdmin ?></strong>
            <small>Pengelola sistem</small>
        </div>

        <div class="users-summary-card">
            <span class="users-summary-label">Petugas</span>
            <strong><?= $totalPetugas ?></strong>
            <small>Penangan pengaduan</small>
        </div>

        <div class="users-summary-card">
            <span class="users-summary-label">Pelapor</span>
            <strong><?= $totalPelapor ?></strong>
            <small>Pengguna layanan</small>
        </div>
    </div>

    <div class="users-content-grid">

        <section class="users-table-panel">
            <div class="users-panel-heading">
                <div>
                    <span class="users-eyebrow">DAFTAR AKUN</span>
                    <h2>Seluruh Pengguna</h2>
                    <p>Informasi akun yang terdaftar dalam sistem.</p>
                </div>
                <span class="users-total-badge"><?= count($users) ?> akun</span>
            </div>

            <form method="GET" class="users-filter">
                <div class="users-search">
                    <span>⌕</span>
                    <input
                        type="text"
                        name="cari"
                        placeholder="Cari nama atau username..."
                        value="<?= eUsers($keyword) ?>"
                    >
                </div>

                <select name="role">
                    <option value="">Semua Role</option>
                    <option value="admin" <?= $filterRole === 'admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="petugas" <?= $filterRole === 'petugas' ? 'selected' : '' ?>>Petugas</option>
                    <option value="pelapor" <?= $filterRole === 'pelapor' ? 'selected' : '' ?>>Pelapor</option>
                </select>

                <button type="submit" class="users-filter-button">Terapkan</button>

                <?php if ($keyword !== '' || $filterRole !== ''): ?>
                    <a href="users.php" class="users-reset-button">Reset</a>
                <?php endif; ?>
            </form>

            <div class="users-table-wrap">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th class="users-action-heading">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (!$users): ?>
                        <tr>
                            <td colspan="4">
                                <div class="users-empty">
                                    <strong>Data pengguna tidak ditemukan</strong>
                                    <p>Coba gunakan kata kunci atau filter yang berbeda.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <div class="users-person">
                                    <div class="users-person-avatar">
                                        <?= eUsers(strtoupper(substr($user['nama'], 0, 1))) ?>
                                    </div>
                                    <div>
                                        <strong><?= eUsers($user['nama']) ?></strong>
                                        <small>ID Pengguna #<?= (int)$user['id'] ?></small>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <span class="users-username"><?= eUsers($user['username']) ?></span>
                            </td>

                            <td>
                                <span class="users-role users-role-<?= eUsers($user['role']) ?>">
                                    <?= eUsers(ucfirst($user['role'])) ?>
                                </span>
                            </td>

                            <td>
                                <div class="users-actions">
                                    <a
                                        href="users.php?edit=<?= (int)$user['id'] ?>#form-pengguna"
                                        class="users-edit-button"
                                    >Edit</a>

                                    <?php if ((int)$user['id'] !== $idAdminLogin): ?>
                                        <form method="POST" onsubmit="return confirm('Yakin ingin menghapus akun <?= eUsers($user['nama']) ?>?')">
                                            <input type="hidden" name="csrf_token" value="<?= eUsers($_SESSION['csrf_users']) ?>">
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id" value="<?= (int)$user['id'] ?>">
                                            <button type="submit" class="users-delete-button">Hapus</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="users-current-account">Akun Anda</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="users-table-footer">
                Menampilkan <?= count($users) ?> pengguna
            </div>
        </section>

        <section class="users-form-panel" id="form-pengguna">
            <div class="users-panel-heading">
                <div>
                    <span class="users-eyebrow"><?= $editData ? 'PERBARUI AKUN' : 'AKUN BARU' ?></span>
                    <h2><?= $editData ? 'Edit Pengguna' : 'Tambah Pengguna' ?></h2>
                    <p><?= $editData ? 'Ubah informasi akun pengguna.' : 'Daftarkan akun pengguna baru.' ?></p>
                </div>
            </div>

            <form method="POST" class="users-form">
                <input type="hidden" name="csrf_token" value="<?= eUsers($_SESSION['csrf_users']) ?>">
                <input type="hidden" name="aksi" value="<?= $editData ? 'edit' : 'tambah' ?>">

                <?php if ($editData): ?>
                    <input type="hidden" name="id" value="<?= (int)$editData['id'] ?>">
                <?php endif; ?>

                <div class="users-form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        placeholder="Masukkan nama lengkap"
                        value="<?= eUsers($editData['nama'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="users-form-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Masukkan username"
                        value="<?= eUsers($editData['username'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="users-form-group">
                    <label for="password">
                        Password
                        <?php if ($editData): ?>
                            <small>(Kosongkan jika tidak diubah)</small>
                        <?php endif; ?>
                    </label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="<?= $editData ? 'Masukkan password baru jika ingin mengganti' : 'Minimal 6 karakter' ?>"
                        <?= $editData ? '' : 'required' ?>
                        minlength="6"
                    >
                </div>

                <div class="users-form-group">
                    <label for="role">Hak Akses / Role</label>
                    <select id="role" name="role" required>
                        <option value="">Pilih Role</option>
                        <option value="admin" <?= ($editData['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="petugas" <?= ($editData['role'] ?? '') === 'petugas' ? 'selected' : '' ?>>Petugas</option>
                        <option value="pelapor" <?= ($editData['role'] ?? '') === 'pelapor' ? 'selected' : '' ?>>Pelapor</option>
                    </select>
                </div>

                <div class="users-form-info">
                    <strong>Informasi keamanan</strong>
                    <p>Password akan disimpan dalam bentuk hash, bukan teks biasa.</p>
                </div>

                <div class="users-form-actions">
                    <button type="submit" class="users-save-button">
                        <?= $editData ? 'Simpan Perubahan' : 'Simpan Pengguna' ?>
                    </button>

                    <?php if ($editData): ?>
                        <a href="users.php" class="users-cancel-button">Batal</a>
                    <?php else: ?>
                        <button type="reset" class="users-cancel-button">Reset</button>
                    <?php endif; ?>
                </div>
            </form>
        </section>

    </div>
</div>

<?php require '../includes/footer.php'; ?>

</body>
</html>
