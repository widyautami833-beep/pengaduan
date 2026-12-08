
<?php
session_start();

require_once __DIR__ . '/config/database.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {

        $stmt = $pdo->prepare("
            SELECT id, nama, username, password, role
            FROM users
            WHERE username = ?
            LIMIT 1
        ");

        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            header('Location: index.php');
            exit;

        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | SI-Pengaduan</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">

<div class="login-container">

    <div class="login-left">
        <div class="brand">
            <div class="brand-icon">S</div>
            <span>SI-PENGADUAN</span>
        </div>

        <div class="welcome">
            <span class="welcome-label">SISTEM LAYANAN SEKOLAH</span>
            <h1>Sampaikan Pengaduan, Wujudkan Pelayanan Lebih Baik.</h1>
            <p>
                Platform pengaduan layanan sekolah untuk membantu
                menyampaikan, mengelola, dan memantau pengaduan
                secara mudah dan terstruktur.
            </p>
        </div>

        <div class="login-footer">
            Sistem Pengaduan Layanan Sekolah
        </div>
    </div>

    <div class="login-right">

        <div class="login-form">

            <div class="form-heading">
                <h2>Selamat Datang!</h2>
                <p>Silakan masuk menggunakan akun Anda.</p>
            </div>

            <?php if ($error): ?>
                <div class="alert-error">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="form-group">
                    <label>Username</label>
                    <input
                        type="text"
                        name="username"
                        placeholder="Masukkan username"
                        value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input
                        type="password"
                        name="password"
                        placeholder="Masukkan password"
                        required
                    >
                </div>

                <button type="submit" class="btn-login">
                    Masuk ke Sistem
                </button>

            </form>

            <div class="login-note">
                Gunakan akun yang telah diberikan oleh administrator.
            </div>

        </div>

    </div>

</div>

</body>
</html>
