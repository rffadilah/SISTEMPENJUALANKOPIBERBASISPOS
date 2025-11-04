SISTEM PENJUALAN KOPI BERBASIS POS

Proyek sederhana berbasis PHP (procedural) untuk sistem penjualan kopi (POS) — berisi login, daftar produk, keranjang, dan checkout sederhana ke database MySQL.

Tujuan
- Demo POS sederhana yang bisa dijalankan di XAMPP.

Fitur yang dibuat
- Login / Logout (session)
- Halaman dashboard
- Daftar produk (kategori sederhana)
- Keranjang berbasis session
- Checkout menyimpan data penjualan dan itemnya ke DB

Persyaratan
- XAMPP / PHP + MySQL
- Letakkan folder ini di `htdocs` (contoh: `C:\xampp2\htdocs\SISTEMPENJUALANKOPIBERBASISPOS`)

Langkah instalasi cepat
1. Import `init.sql` ke MySQL (via phpMyAdmin atau MySQL CLI) — file ada di folder proyek.
2. Sesuaikan koneksi database di `config/db.php` jika perlu (host, username, password, dbname).
3. Mulai Apache & MySQL, lalu buka http://localhost/SISTEMPENJUALANKOPIBERBASISPOS/

Default akun admin (dibuat otomatis saat login pertama kali jika belum ada):
- username: `admin`
- password: `admin123`

Catatan keamanan
- Kode ini dimaksudkan untuk demo/learning. Untuk produksi, tambahkan proteksi CSRF, validasi lebih ketat, HTTPS, dan hardening lainnya.
