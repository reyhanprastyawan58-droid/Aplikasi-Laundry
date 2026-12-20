<?php
header('Content-Type: application/json; charset=utf-8');
const KAT = ['biasa', 'noda', 'rawan_luntur'];
function out($d, $c = 200) { http_response_code($c); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
function galat($p, $c = 400) { out(['galat' => $p], $c); }
function teks($in, $k, $max, $wajib = true) {
  $v = trim((string)($in[$k] ?? ''));
  if ($wajib && $v === '') galat("Kolom $k wajib diisi.");
  if (mb_strlen($v) > $max) galat("Kolom $k terlalu panjang (maks $max).");
  return $v;
}
set_exception_handler(function ($e) { error_log($e); galat('Kesalahan server.', 500); });
require __DIR__ . '/koneksi.php';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// Kunci AI hanya dibaca di sini (server). Hasil AI divalidasi sebelum dipakai.
function tanyaAI($ai, $catatan) {
  $body = ['model' => $ai['model'], 'temperature' => 0.2, 'messages' => [
    ['role' => 'system', 'content' => 'Kamu asisten laundry. Baca catatan pelanggan, pilih satu kategori: biasa, noda, atau rawan_luntur. Beri saran penanganan singkat (maks 150 karakter). Jangan menjanjikan noda pasti hilang. Balas HANYA JSON: {"kategori":"...","saran":"..."}'],
    ['role' => 'user', 'content' => $catatan]]];
  $ch = curl_init($ai['url']);
  curl_setopt_array($ch, [CURLOPT_POST => 1, CURLOPT_RETURNTRANSFER => 1, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $ai['key']],
    CURLOPT_POSTFIELDS => json_encode($body)]);
  $res = curl_exec($ch); $kode = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  if ($res === false || $kode !== 200) return null;
  $txt = json_decode($res, true)['choices'][0]['message']['content'] ?? '';
  if (!preg_match('/\{.*\}/s', (string)$txt, $mm)) return null;
  $j = json_decode($mm[0], true);
  if (!is_array($j) || !in_array($j['kategori'] ?? '', KAT, true) || !is_string($j['saran'] ?? null)) return null;
  $saran = mb_substr(trim($j['saran']), 0, 200);
  if (preg_match('/pasti|dijamin|100%/i', $saran)) $saran = 'Tangani hati-hati; hasil tidak dijamin.';
  return ['kategori' => $j['kategori'], 'saran' => $saran];
}

$m = $_SERVER['REQUEST_METHOD']; $r = $_GET['r'] ?? '';
$in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) $in = [];

if ($r === 'login' && $m === 'POST') {
  $s = $pdo->prepare('SELECT id, password_hash FROM users WHERE username = ?');
  $s->execute([trim((string)($in['username'] ?? ''))]); $u = $s->fetch();
  if (!$u || !password_verify((string)($in['password'] ?? ''), $u['password_hash'])) galat('Nama pengguna atau kata sandi salah.', 401);
  session_regenerate_id(true); $_SESSION['uid'] = $u['id']; out(['ok' => true]);
}
if (empty($_SESSION['uid'])) galat('Harus login dulu.', 401);

if ($r === 'logout' && $m === 'POST') { session_destroy(); out(['ok' => true]); }

if ($r === 'customers' && $m === 'GET') {
  $q = '%' . trim($_GET['q'] ?? '') . '%';
  $s = $pdo->prepare('SELECT id, name, phone, address FROM customers WHERE name LIKE ? OR phone LIKE ? ORDER BY name LIMIT 50');
  $s->execute([$q, $q]); out($s->fetchAll());
}
if ($r === 'customers' && $m === 'POST') {
  $nama = teks($in, 'nama', 100); $hp = teks($in, 'hp', 15); $alamat = teks($in, 'alamat', 255);
  if (!preg_match('/^[0-9]{9,15}$/', $hp)) galat('Nomor HP harus 9-15 angka.');
  try { $pdo->prepare('INSERT INTO customers(name, phone, address) VALUES (?, ?, ?)')->execute([$nama, $hp, $alamat]); }
  catch (PDOException $e) { if ($e->getCode() === '23000') galat('Nomor HP sudah terdaftar.', 409); throw $e; }
  out(['id' => (int)$pdo->lastInsertId()], 201);
}
if ($r === 'customer' && $m === 'GET') {
  $id = (int)($_GET['id'] ?? 0);
  $s = $pdo->prepare('SELECT id, name, phone, address FROM customers WHERE id = ?'); $s->execute([$id]);
  $c = $s->fetch(); if (!$c) galat('Pelanggan tidak ditemukan.', 404);
  $s = $pdo->prepare('SELECT id, created_at, paket, status, weight_kg, category FROM orders WHERE customer_id = ? ORDER BY created_at DESC, id DESC');
  $s->execute([$id]); $c['riwayat'] = $s->fetchAll(); out($c);
}
if ($r === 'orders' && $m === 'POST') {
  $cid = (int)($in['pelanggan_id'] ?? 0);
  $s = $pdo->prepare('SELECT id FROM customers WHERE id = ?'); $s->execute([$cid]);
  if (!$s->fetch()) galat('Pelanggan tidak ditemukan.', 404);
  $berat = $in['berat'] ?? null; if (!is_numeric($berat) || $berat < 0.1 || $berat > 100) galat('Berat harus 0,1 sampai 100 kg.');
  $paket = $in['paket'] ?? ''; if (!in_array($paket, ['reguler', 'kilat'], true)) galat('Paket tidak valid.');
  $kat = $in['kategori'] ?? 'biasa'; if (!in_array($kat, KAT, true)) galat('Kategori tidak valid.');
  $cat = teks($in, 'catatan', 1000, false); $tip = teks($in, 'saran', 255, false);
  $pdo->prepare('INSERT INTO orders(customer_id, weight_kg, paket, notes, category, ai_tip, created_by) VALUES (?,?,?,?,?,?,?)')
      ->execute([$cid, $berat, $paket, $cat, $kat, $tip, $_SESSION['uid']]);
  out(['id' => (int)$pdo->lastInsertId()], 201);
}
if ($r === 'orders' && $m === 'GET') {  // daftar kerja: kilat dulu, lalu urut waktu masuk
  out($pdo->query("SELECT o.id, o.weight_kg, o.paket, o.notes, o.category, o.ai_tip, o.status, o.created_at, c.name, c.phone, c.address
    FROM orders o JOIN customers c ON c.id = o.customer_id
    WHERE o.status NOT IN ('diambil','batal')
    ORDER BY (o.paket = 'kilat') DESC, o.created_at ASC, o.id ASC")->fetchAll());
}
if (($r === 'order_status' || $r === 'order_category') && $m === 'POST') {
  $id = (int)($in['id'] ?? 0);
  $s = $pdo->prepare('SELECT status FROM orders WHERE id = ?'); $s->execute([$id]); $o = $s->fetch();
  if (!$o) galat('Pesanan tidak ditemukan.', 404);
  if (in_array($o['status'], ['diambil', 'batal'], true)) galat('Pesanan sudah selesai.', 409);
  if ($r === 'order_status') {
    $st = $in['status'] ?? ''; if (!in_array($st, ['dicuci', 'disetrika', 'siap', 'diambil', 'batal'], true)) galat('Status tidak valid.');
    $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$st, $id]);
  } else {
    $kat = $in['kategori'] ?? ''; if (!in_array($kat, KAT, true)) galat('Kategori tidak valid.');
    $pdo->prepare('UPDATE orders SET category = ? WHERE id = ?')->execute([$kat, $id]);
  }
  out(['ok' => true]);
}
if ($r === 'ai' && $m === 'POST') {
  $catatan = teks($in, 'catatan', 1000);
  $hasil = tanyaAI($cfg['ai'], $catatan);
  if (!$hasil) galat('AI sedang gagal atau lambat. Pilih kategori sendiri; pesanan tetap bisa disimpan.', 502);
  out($hasil);
}
galat('Endpoint tidak ditemukan.', 404);
