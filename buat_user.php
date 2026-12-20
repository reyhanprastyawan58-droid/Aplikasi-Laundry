<?php
// Pakai: php buat_user.php namapengguna katasandi
if (PHP_SAPI !== 'cli' || $argc < 3) exit("Pakai: php buat_user.php namapengguna katasandi\n");
require __DIR__ . '/koneksi.php';
$pdo->prepare('INSERT INTO users(username, password_hash) VALUES (?, ?)')
    ->execute([$argv[1], password_hash($argv[2], PASSWORD_DEFAULT)]);
echo "Pengguna dibuat.\n";
