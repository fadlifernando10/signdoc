# 🛡️ SignDoc — Sistem Tanda Tangan Digital

**Versi:** 1.0.0 | **Platform:** PHP Native + MySQL + Bootstrap 5  
**Kriptografi:** RSA 2048 + AES-256-CBC + SHA-256

---

## 📁 Struktur Folder

```
signdoc/
├── config/
│   ├── config.php          ← Konfigurasi app, path, AES key
│   └── database.php        ← Koneksi MySQLi
├── includes/
│   ├── functions.php       ← Semua fungsi kriptografi & helpers
│   ├── header.php          ← Sidebar + Topbar layout
│   └── footer.php          ← Bootstrap JS + scripts
├── vendor/
│   ├── phpqrcode/
│   │   └── qrlib.php       ← QR Code library (install manual)
│   └── dompdf/
│       └── autoload.inc.php ← PDF library (install manual)
├── uploads/                ← File dokumen (nama acak)
├── signatures/             ← File .sig tanda tangan
├── keys/                   ← Kunci privat terenkripsi AES-256
├── assets/
│   └── qrcodes/            ← File QR Code PNG
├── index.php               ← Redirect ke login/dashboard
├── login.php               ← Halaman login
├── register.php            ← Register + generate RSA key pair
├── dashboard.php           ← Dashboard utama
├── upload.php              ← Upload PDF/TXT dokumen
├── sign.php                ← Tanda tangani dokumen
├── verify.php              ← Verifikasi tanda tangan
├── documents.php           ← Riwayat dokumen
├── signatures.php          ← Riwayat tanda tangan
├── profile.php             ← Profil & lihat kunci RSA
├── export_pdf.php          ← Export laporan PDF verifikasi
├── verify_public.php       ← Verifikasi publik via QR Code
├── logout.php              ← Logout
├── database.sql            ← SQL schema database
└── .htaccess               ← Security rules
```

---

## ⚡ Instalasi XAMPP (Windows) — Step by Step

### Prasyarat
- **XAMPP** for Windows (PHP 7.4+ atau 8.0+)
- PHP extension yang dibutuhkan: `openssl`, `mysqli`, `gd`, `mbstring`

---

### Langkah 1 — Verifikasi OpenSSL Aktif

1. Buka `C:\xampp\php\php.ini`
2. Cari baris berikut dan **hapus titik koma (`;`)** di depannya:
   ```
   ;extension=openssl
   ```
   Menjadi:
   ```
   extension=openssl
   ```
3. Pastikan juga aktif:
   ```
   extension=mysqli
   extension=gd
   extension=mbstring
   ```
4. **Restart Apache** di XAMPP Control Panel.

---

### Langkah 2 — Copy File Proyek

1. Copy seluruh folder `signdoc/` ke:
   ```
   C:\xampp\htdocs\signdoc\
   ```

---

### Langkah 3 — Buat Database

1. Buka browser → `http://localhost/phpmyadmin`
2. Klik **SQL** tab
3. Paste isi file `database.sql` dan klik **Go**

Atau via terminal XAMPP:
```bash
C:\xampp\mysql\bin\mysql.exe -u root -e "source C:/xampp/htdocs/signdoc/database.sql"
```

---

### Langkah 4 — Konfigurasi Aplikasi

Edit file `config/config.php`:

```php
define('DB_HOST',     'localhost');
define('DB_USER',     'root');
define('DB_PASS',     '');           // Password MySQL Anda (kosong di XAMPP default)
define('DB_NAME',     'signdoc');

define('APP_URL',     'http://localhost/signdoc');

// WAJIB GANTI di production!
define('AES_SECRET_KEY', 'GantiDenganKunciRahasiaYangPanjang32Char!');
```

> ⚠️ **PENTING:** Ganti `AES_SECRET_KEY` dengan string acak 32+ karakter sebelum deploy ke production!

---

### Langkah 5 — Buat Folder & Permission

Folder berikut harus ada dan bisa ditulis oleh PHP:

```
signdoc/uploads/
signdoc/signatures/
signdoc/keys/
signdoc/assets/qrcodes/
```

Di Windows, folder ini biasanya sudah writable. Jika ada error:
- Klik kanan folder → Properties → Security → Tambah Full Control untuk user `IUSR` atau `Everyone`

---

### Langkah 6 — Install Library Opsional

#### A. phpqrcode (untuk QR Code lokal)
1. Download dari: https://sourceforge.net/projects/phpqrcode/
2. Extract dan copy `qrlib.php` + semua file `.php` ke:
   ```
   signdoc/vendor/phpqrcode/
   ```
> Tanpa library ini, QR code menggunakan Google Charts API sebagai fallback.

#### B. dompdf (untuk export PDF server-side)
**Via Composer (direkomendasikan):**
```bash
cd C:\xampp\htdocs\signdoc
composer require dompdf/dompdf
```
**Manual:**
1. Download dari: https://github.com/dompdf/dompdf/releases
2. Extract ke `signdoc/vendor/dompdf/`
3. Edit `export_pdf.php`, ganti path autoload

> Tanpa dompdf, laporan menggunakan HTML print dialog browser.

---

### Langkah 7 — Akses Aplikasi

Buka browser → `http://localhost/signdoc`

**Daftar akun baru** di halaman Register → RSA 2048-bit key pair akan di-generate otomatis!

---

## 🔐 Penjelasan Kriptografi

### 1. RSA 2048-bit Key Pair Generation

Saat register, sistem memanggil:
```php
$config = [
    'private_key_bits' => 2048,
    'private_key_type' => OPENSSL_KEYTYPE_RSA,
    'digest_alg'       => 'sha256',
];
$res = openssl_pkey_new($config);
```
Menghasilkan **dua kunci**:
- **Public Key** → disimpan di database, digunakan untuk verifikasi
- **Private Key** → dienkripsi AES-256, disimpan di `/keys/`

### 2. Enkripsi Private Key (AES-256-CBC)

```php
$iv         = random_bytes(16);                    // IV acak 128-bit
$ciphertext = openssl_encrypt(
    $privateKeyPem,
    'AES-256-CBC',
    AES_SECRET_KEY,
    OPENSSL_RAW_DATA,
    $iv
);
// Simpan: base64(IV + ciphertext)
$stored = base64_encode($iv . $ciphertext);
```

### 3. SHA-256 Document Hashing

```php
$hash = hash_file('sha256', $filePath);
// Contoh: "a1b2c3d4...64 hex chars"
```
Hash ini adalah "sidik jari" unik dokumen. Jika 1 byte berubah, hashnya berbeda total.

### 4. Digital Signature (openssl_sign)

```php
// Decrypt private key dari AES
$privateKey  = openssl_pkey_get_private($decryptedPem);
// Tanda tangani SELURUH ISI FILE
openssl_sign($fileContent, $signature, $privateKey, OPENSSL_ALGO_SHA256);
// Simpan binary .sig file
file_put_contents("signatures/abc.sig", $signature);
```

**Yang sebenarnya terjadi di balik layar:**
1. OpenSSL menghitung SHA-256 dari `$fileContent`
2. Mengenkripsi hash dengan private key RSA (operasi PKCS#1 v1.5)
3. Menghasilkan binary signature ~256 bytes

### 5. Verifikasi (openssl_verify)

```php
$publicKey = openssl_pkey_get_public($publicKeyPem);
$result = openssl_verify($fileContent, $sigBytes, $publicKey, OPENSSL_ALGO_SHA256);
// 1 = VALID, 0 = INVALID, -1 = ERROR
```

### 6. Deteksi Modifikasi Dokumen

```php
$currentHash = hash_file('sha256', $filePath);
$isModified  = ($currentHash !== $storedHash); // Stored at upload time
```

---

## 🔒 Fitur Keamanan

| Fitur | Implementasi |
|-------|-------------|
| SQL Injection | `mysqli_prepare()` + `bind_param()` di semua query |
| Password | `password_hash(..., PASSWORD_BCRYPT, ['cost'=>12])` |
| XSS | `htmlspecialchars()` + `strip_tags()` di semua output |
| CSRF | Token acak 64-hex per session, divalidasi setiap POST |
| Upload | Validasi ekstensi + MIME type via `finfo` |
| Random Filename | `bin2hex(random_bytes(16))` untuk nama file upload |
| Session Hijacking | `session_regenerate_id(true)` setelah login |
| Private Key | Tidak pernah dikirim ke browser, hanya digunakan server-side |
| Folder Security | `.htaccess` blokir akses langsung ke `/keys/`, `/signatures/`, `/uploads/` |

---

## 🛠️ Troubleshooting

### Error: "OpenSSL key generation failed"
- Pastikan extension `openssl` aktif di `php.ini`
- Restart Apache setelah edit `php.ini`
- Cek XAMPP Shell: `php -m | grep openssl`

### Error: "Database connection failed"
- Pastikan MySQL service running di XAMPP
- Cek DB_USER, DB_PASS, DB_NAME di `config/config.php`
- Buat database jika belum ada: `CREATE DATABASE signdoc;`

### Error: Upload gagal
- Cek permission folder `uploads/`
- Cek `upload_max_filesize` dan `post_max_size` di `php.ini`:
  ```
  upload_max_filesize = 20M
  post_max_size = 25M
  ```

### QR Code tidak muncul
- Pastikan folder `assets/qrcodes/` ada dan writable
- Install phpqrcode library (lihat Langkah 6A)
- Fallback ke Google Charts API jika library tidak ada

### Export PDF tidak berfungsi
- Install dompdf (lihat Langkah 6B)
- Tanpa dompdf: laporan ditampilkan sebagai HTML, gunakan Ctrl+P untuk print ke PDF

---

## 📋 Alur Penggunaan

```
Register → [RSA Key Pair Generated] → Login
    ↓
Upload PDF/TXT → [SHA-256 Hash Computed]
    ↓
Tanda Tangani → [AES Decrypt Key] → [openssl_sign] → Simpan .sig
    ↓
Verifikasi → [openssl_verify] → VALID / INVALID
    ↓
(Opsional) Export PDF Laporan / Scan QR Code
```

---

## 📞 Catatan Produksi (Production Checklist)

- [ ] Ganti `AES_SECRET_KEY` di `config.php` (min. 32 karakter acak)
- [ ] Ganti password database default
- [ ] Aktifkan HTTPS (SSL/TLS)
- [ ] Set `display_errors = Off` di `php.ini`
- [ ] Backup folder `/keys/` secara berkala
- [ ] Jalankan MySQL dengan user non-root
- [ ] Install phpqrcode dan dompdf untuk fitur lengkap
