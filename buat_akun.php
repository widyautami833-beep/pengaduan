
<?php

require_once 'config/database.php';

$akun = [
    ['Administrator', 'admin', 'admin123', 'admin'],
    ['Petugas Sekolah', 'petugas', 'petugas123', 'petugas'],
    ['Pelapor Siswa', 'pelapor', 'pelapor123', 'pelapor']
];

$stmt = $pdo->prepare("
    INSERT INTO users (nama, username, password, role)
    VALUES (?, ?, ?, ?)
");

foreach ($akun as $data) {
    $passwordHash = password_hash($data[2], PASSWORD_DEFAULT);

    $stmt->execute([
        $data[0],
        $data[1],
        $passwordHash,
        $data[3]
    ]);
}

echo "Berhasil membuat 3 akun pengguna!";
