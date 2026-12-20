# Aplikasi Laundry (Studi Kasus 2) - Kebutuhan dan Endpoint

## A. Daftar kebutuhan (dari keputusan akhir percakapan)
Masalah: nota kertas hilang/pudar, cucian tertukar, salah antar. Tujuan: pesanan tercatat rapi, jelas siapa punya apa.

| No | Kebutuhan |
|----|-----------|
| K1 | Data pelanggan: nama, nomor HP, alamat. |
| K2 | Pelanggan dikenali dari **nomor HP**, bukan nama (ada 4 pelanggan bernama Dewi). Satu nomor HP hanya untuk satu pelanggan. |
| K3 | Nama tetap bisa dipakai untuk **mencari** pelanggan. |
| K4 | Pesanan mencatat: pelanggan, berat (kg), paket (reguler/kilat), catatan cucian. |
| K5 | Status pesanan: diterima, dicuci, disetrika, siap, diambil. Pesanan yang dibatalkan ditandai **batal**. |
| K6 | Daftar kerja: paket **kilat di atas**, sisanya urut waktu masuk. Pesanan **diambil** atau **batal** tidak tampil. |
| K7 | Fitur AI: membaca catatan pelanggan, menentukan kategori (biasa, noda, rawan luntur) dan memberi saran penanganan singkat. |
| K8 | Petugas **dapat mengganti** kategori hasil AI. |
| K9 | AI tidak boleh menjanjikan noda pasti hilang. |
| K10 | Jika AI gagal: tampil pesan, pesanan **tetap bisa disimpan**, kategori dipilih petugas sendiri. |
| K11 | Riwayat pelanggan: tanggal pesan, paket, status. |
| K12 | Login nama pengguna + kata sandi untuk 4 petugas. Pelanggan tidak memakai aplikasi. Kata sandi tidak dipaksa rumit. |

**Sengaja tidak dibuat** (ditolak/ditunda di percakapan): poin member (10 kali cuci gratis 1; "ora usah dulu") dan peta pelacakan motor kurir ("mboten", antar hanya satu kampung).

## B. Daftar endpoint
Semua lewat `api.php?r=<nama>`, JSON. Selain `login`, wajib sudah login (sesi); jika belum, jawaban 401. Galat berbentuk `{"galat":"pesan"}`.

| Metode | Alamat | Fungsi |
|--------|--------|--------|
| POST | `api.php?r=login` | Masuk |
| POST | `api.php?r=logout` | Keluar |
| GET | `api.php?r=customers&q=dewi` | Cari pelanggan (nama atau HP) |
| POST | `api.php?r=customers` | Tambah pelanggan |
| GET | `api.php?r=customer&id=1` | Detail pelanggan + riwayat |
| POST | `api.php?r=orders` | Buat pesanan |
| GET | `api.php?r=orders` | Daftar kerja |
| POST | `api.php?r=order_status` | Ubah status / batalkan |
| POST | `api.php?r=order_category` | Ganti kategori |
| POST | `api.php?r=ai` | Analisis catatan lewat OmniRoute |

Contoh:
- `login` - minta `{"username":"sari","password":"1234"}`, jawab `{"ok":true}`
- `customers` (POST) - minta `{"nama":"Dewi","hp":"081234567890","alamat":"Jl. Mawar 5"}`, jawab 201 `{"id":3}`; HP kembar -> 409 `{"galat":"Nomor HP sudah terdaftar."}`
- `orders` (POST) - minta `{"pelanggan_id":3,"berat":2.5,"paket":"kilat","catatan":"kemeja putih kena kopi","kategori":"noda","saran":"Bilas dingin"}`, jawab 201 `{"id":7}`
- `orders` (GET) - jawab `[{"id":7,"name":"Dewi","paket":"kilat","status":"diterima","category":"noda",...}]`
- `order_status` - minta `{"id":7,"status":"dicuci"}` (nilai: dicuci, disetrika, siap, diambil, batal), jawab `{"ok":true}`; pesanan sudah diambil/batal -> 409
- `order_category` - minta `{"id":7,"kategori":"rawan_luntur"}`, jawab `{"ok":true}`
- `ai` - minta `{"catatan":"kemeja putih kena kopi, batik baru jangan dicampur"}`, jawab `{"kategori":"rawan_luntur","saran":"Pisahkan batik, cuci air dingin."}`; gagal -> 502 dan pesanan tetap bisa disimpan manual

## C. Keamanan dasar
API key hanya di `config.php` (server, tidak ikut dikumpulkan); kata sandi di-hash `password_hash`; semua query memakai prepared statement; input divalidasi di server; tampilan memakai `textContent` (anti XSS); cookie sesi HttpOnly + SameSite; galat server tidak membocorkan detail.

## D. Cara menjalankan
1. Salin folder ke `htdocs` (XAMPP), jalankan Apache dan MySQL.
2. Impor `schema.sql` (phpMyAdmin).
3. Salin `config.sample.php` jadi `config.php`, isi API key dan nama model dari ruang ujian.
4. Buat petugas: `php buat_user.php sari 1234` (ulangi sampai 4 orang).
5. Buka `http://localhost/laundry/`.
