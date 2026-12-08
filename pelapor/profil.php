<?php
session_start();

require_once __DIR__ . '/../config/database.php';

// Pemeriksaan hak akses pelapor
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'pelapor') {
    header('Location: ../login.php');
    exit;
}


if (!function_exists('eProfil')) {
    function eProfil($value) {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$idPelapor = (int) ($_SESSION['user_id'] ?? 0);

if (empty($_SESSION['csrf_profil'])) {
    $_SESSION['csrf_profil'] = bin2hex(random_bytes(32));
}

$pesan = '';
$jenisPesan = '';

$stmt = $pdo->prepare("SELECT id, nama, username, role FROM users WHERE id = ? AND role = 'pelapor' LIMIT 1");
$stmt->execute([$idPelapor]);
$profil = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profil) {
    die('Data profil tidak ditemukan.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_profil'], $token)) {
        $pesan = 'Permintaan tidak valid. Silakan muat ulang halaman.';
        $jenisPesan = 'error';
    } else {
        $nama = trim($_POST['nama'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($nama === '' || $username === '') {
            $pesan = 'Nama dan username wajib diisi.';
            $jenisPesan = 'error';
        } elseif (mb_strlen($nama) > 100 || mb_strlen($username) > 50) {
            $pesan = 'Nama maksimal 100 karakter dan username maksimal 50 karakter.';
            $jenisPesan = 'error';
        } elseif ($password !== '' && strlen($password) < 6) {
            $pesan = 'Password baru minimal 6 karakter.';
            $jenisPesan = 'error';
        } else {
            // Periksa apakah username sudah digunakan akun lain.
            $cek = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1");
            $cek->execute([$username, $idPelapor]);

            if ($cek->fetch()) {
                $pesan = 'Username tersebut sudah digunakan. Silakan pilih username lain.';
                $jenisPesan = 'error';
            } else {
                if ($password !== '') {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                    $update = $pdo->prepare("
                        UPDATE users
                        SET nama = ?, username = ?, password = ?
                        WHERE id = ? AND role = 'pelapor'
                    ");
                    $update->execute([$nama, $username, $passwordHash, $idPelapor]);
                } else {
                    $update = $pdo->prepare("
                        UPDATE users
                        SET nama = ?, username = ?
                        WHERE id = ? AND role = 'pelapor'
                    ");
                    $update->execute([$nama, $username, $idPelapor]);
                }

                $_SESSION['nama'] = $nama;
                $_SESSION['username'] = $username;

                $pesan = 'Profil berhasil diperbarui.';
                $jenisPesan = 'success';

                $stmt = $pdo->prepare("SELECT id, nama, username, role FROM users WHERE id = ? LIMIT 1");
                $stmt->execute([$idPelapor]);
                $profil = $stmt->fetch(PDO::FETCH_ASSOC);
            }
        }
    }
}

$pageTitle = 'Profil Saya';
$activeMenu = 'profil';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="profile-page">
    <div class="profile-heading">
        <div>
            <span class="profile-eyebrow">PENGATURAN AKUN</span>
            <h1>Profil Saya</h1>
            <p>Kelola informasi akun yang digunakan untuk mengakses SI-Pengaduan.</p>
        </div>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="profile-alert <?= $jenisPesan === 'success' ? 'success' : 'error' ?>">
            <?= eProfil($pesan) ?>
        </div>
    <?php endif; ?>

    <div class="profile-layout">
        <div class="profile-info-card">
            <div class="profile-avatar">
                <?= strtoupper(substr($profil['nama'], 0, 1)) ?>
            </div>

            <h2><?= eProfil($profil['nama']) ?></h2>
            <p>@<?= eProfil($profil['username']) ?></p>

            <span class="profile-role">PELAPOR</span>

            <div class="profile-info-note">
                <strong>Informasi akun</strong>
                <p>Pastikan nama dan username selalu sesuai agar akun mudah dikenali.</p>
            </div>
        </div>

        <div class="profile-form-card">
            <div class="profile-form-heading">
                <h2>Edit Informasi Profil</h2>
                <p>Ubah informasi akun melalui formulir berikut.</p>
            </div>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token"
                       value="<?= eProfil($_SESSION['csrf_profil']) ?>">

                <div class="profile-form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        maxlength="100"
                        value="<?= eProfil($profil['nama']) ?>"
                        placeholder="Masukkan nama lengkap"
                        required
                    >
                </div>

                <div class="profile-form-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        maxlength="50"
                        value="<?= eProfil($profil['username']) ?>"
                        placeholder="Masukkan username"
                        required
                    >
                </div>

                <div class="profile-form-divider"></div>

                <div class="profile-password-heading">
                    <h3>Ubah Password</h3>
                    <p>Kosongkan jika tidak ingin mengganti password.</p>
                </div>

                <div class="profile-form-group">
                    <label for="password">Password Baru</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="6"
                        placeholder="Masukkan password baru"
                        autocomplete="new-password"
                    >
                    <small>Password baru minimal 6 karakter.</small>
                </div>

                <div class="profile-form-actions">
                    <a href="index.php" class="profile-cancel-btn">Kembali</a>
                    <button type="submit" class="profile-save-btn">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
