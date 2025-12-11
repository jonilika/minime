# SecureApp - Mini Secure Web Application

A secure PHP web application demonstrating fundamental security practices for user management, data submission, and file handling.

## Cara Menjalankan Aplikasi

### Prasyarat
- PHP 7.4 atau lebih baru
- Web server (Apache/Nginx) atau PHP built-in server
- Ekstensi PHP: PDO, PDO_SQLite, fileinfo

### Langkah Menjalankan

#### Menggunakan PHP Built-in Server
```bash
cd /path/to/tugasphp
php -S localhost:8000
```
Buka browser dan akses: `http://localhost:8000`

#### Menggunakan XAMPP/MAMP/Laragon
1. Salin folder project ke direktori `htdocs` (XAMPP) atau `www` (Laragon)
2. Jalankan Apache
3. Akses melalui browser: `http://localhost/tugasphp`

### Struktur Direktori
```
tugasphp/
├── config/
│   ├── config.php      # Konfigurasi aplikasi
│   └── database.php    # Koneksi database SQLite
├── includes/
│   ├── security.php    # Utilitas keamanan
│   ├── file_handler.php # Handler file upload/download
│   ├── header.php      # Template header
│   └── footer.php      # Template footer
├── public/
│   └── css/
│       └── style.css   # Stylesheet
├── uploads/            # Direktori file upload (per user)
├── data/               # Database SQLite (auto-generated)
├── index.php           # Entry point
├── register.php        # Halaman registrasi
├── login.php           # Halaman login
├── logout.php          # Proses logout
├── dashboard.php       # Dashboard user
├── submit.php          # Form submit data & file
├── files.php           # Manajemen file
├── download.php        # Download file (secure)
├── .htaccess           # Konfigurasi Apache
└── README.md           # Dokumentasi
```

## Penjelasan Fitur

### 1. User Management
- **Register**: Pendaftaran user baru dengan validasi username, email, dan password
- **Login**: Autentikasi user dengan verifikasi password hash
- **Session Handling**: Manajemen sesi yang aman dengan regenerasi session ID

### 2. Data Submission
- **Form Submit**: User dapat mengirim data teks (judul dan konten)
- **File Upload**: Upload file dengan sanitasi dan validasi
- **Dashboard**: Tampilan ringkasan data dan file user

### 3. File Download
- **Secure Download**: File hanya dapat diunduh oleh pemiliknya
- **Authorization Check**: Verifikasi kepemilikan file sebelum download
- **Protected Storage**: File disimpan dengan nama acak di luar akses langsung

## Penjelasan Aspek Keamanan

### 1. Password Hashing (bcrypt)
**File**: `includes/security.php`
```php
function hashPassword(string $password): string {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
}
```
- Password di-hash menggunakan bcrypt dengan cost factor 12
- Password plaintext tidak pernah disimpan di database
- Menggunakan fungsi `password_verify()` untuk verifikasi

### 2. CSRF Protection
**File**: `includes/security.php`
```php
function generateCsrfToken(): string {
    $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    return $_SESSION[CSRF_TOKEN_NAME];
}
```
- Setiap form memiliki hidden token CSRF
- Token divalidasi pada setiap POST request
- Menggunakan `hash_equals()` untuk perbandingan aman

### 3. Input Validation
**File**: `includes/security.php`
- Validasi format username (alphanumeric, 3-20 karakter)
- Validasi format email dengan `filter_var()`
- Validasi kekuatan password (min 8 karakter, huruf besar/kecil, angka)
- Sanitasi input dengan `htmlspecialchars()` untuk mencegah XSS

### 4. File Upload Sanitization
**File**: `includes/file_handler.php`
```php
function validateUploadedFile(array $file): array {
    // Cek ekstensi file
    // Cek MIME type menggunakan finfo
    // Cek ukuran file
    // Scan konten untuk PHP code
}
```
- Whitelist ekstensi file yang diizinkan
- Verifikasi MIME type menggunakan `finfo`
- Limit ukuran file (5MB)
- Nama file disimpan dengan nama acak (mencegah path traversal)
- Scan konten untuk kode PHP berbahaya

### 5. Access Control untuk Download
**File**: `download.php`
```php
$file = getFileById($fileId, $userId);
if (!$file) {
    redirect('files.php', 'File not found or access denied.', 'error');
}
```
- File hanya dapat diakses oleh pemiliknya
- Query database menyertakan `user_id` untuk authorization
- Path traversal dicegah dengan `realpath()` check
- Direct access ke folder uploads diblokir via `.htaccess`

### 6. No Hardcoded Secrets
**File**: `config/config.php`
- Konfigurasi sensitif menggunakan konstanta
- Tidak ada password atau API key hardcoded
- Database path dan upload dir dikonfigurasi via konstanta

### 7. Secure Session
**File**: `config/config.php`
```php
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Strict');
```
- Cookie session HTTP-only (tidak bisa diakses JavaScript)
- Strict mode untuk mencegah session fixation
- SameSite=Strict untuk mencegah CSRF
- Session ID di-regenerate setelah login

### 8. Additional Security Measures
- **XSS Prevention**: Output di-escape dengan `htmlspecialchars()`
- **SQL Injection Prevention**: Prepared statements dengan PDO
- **Directory Traversal Prevention**: Validasi path dan realpath check
- **Security Headers**: X-Content-Type-Options, X-Frame-Options via .htaccess
- **Error Handling**: Error messages tidak mengekspos informasi sensitif
- **Generic Login Error**: "Invalid username or password" mencegah username enumeration

## Teknologi yang Digunakan
- PHP 7.4+
- SQLite (PDO)
- HTML5/CSS3
- Vanilla JavaScript (minimal)

## Penulis
[Nama Kelompok]

## Lisensi
MIT License
