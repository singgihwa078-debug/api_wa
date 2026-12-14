# API_WA — Aplikasi Web Registrasi Pengguna dengan Integrasi WhatsApp Gateway Fonnte

Aplikasi web berbasis **PHP Native (PDO)**, **MySQL/MariaDB**, **Bootstrap 5**, **JavaScript**, dan **PHP cURL** yang mengintegrasikan proses registrasi pengguna dengan pengiriman notifikasi WhatsApp otomatis melalui **Fonnte API**.

## Struktur Folder Proyek
```text
API_WA/
├── api/
│   ├── register.php               # Pemroses inti registrasi + endpoint JSON API
│   └── whatsapp.php               # Proses kirim ulang notifikasi WA (server-side)
├── assets/
│   ├── css/style.css              # Styling antarmuka Bootstrap 5 bersih & responsif
│   └── js/app.js                  # Validasi form Bootstrap 5 & kecocokan password
├── config/
│   ├── database.php               # Koneksi PDO `api_wa_fonnte`, session, & CSRF helper
│   ├── fonnte.example.php         # Template konfigurasi token Fonnte
│   └── fonnte.php                 # File konfigurasi token rahasia (diabaikan .gitignore)
├── functions/
│   ├── fonnte.php                 # Fungsi kirimWhatsApp(), template dinamis, & log DB
│   └── format_nomor.php           # Fungsi formatNomor() normalisasi & validasi nomor HP
├── includes/
│   ├── footer.php
│   └── header.php
├── pages/
│   ├── laporan.php                # Laporan status registrasi & log pengiriman WhatsApp
│   └── register.php               # Form registrasi & tampilan hasil + status WA
├── .gitignore                     # Mengecualikan config/fonnte.php & .env dari GitHub
├── database.sql                   # Skema database `api_wa_fonnte` + 5 akun pengujian
├── index.php                      # Halaman beranda & ringkasan status gateway
└── README.md                      # Panduan instalasi, konfigurasi Fonnte, & pengujian
```

## 1. Panduan Instalasi & Menjalankan Project di XAMPP
1. **Ekstrak Folder Proyek**:
   Ekstrak folder **`API_WA`** ke dalam direktori `C:\xampp\htdocs\API_WA`.
2. **Aktifkan Layanan XAMPP**:
   - Buka **XAMPP Control Panel**.
   - Klik **Start** pada modul **Apache** dan **MySQL**.
   - Pastikan ekstensi PHP `curl` aktif pada `C:\xampp\php\php.ini` (baris `extension=curl` tidak diawali tanda `;`).
3. **Import Database via phpMyAdmin**:
   - Buka browser dan akses `http://localhost/phpmyadmin`.
   - Klik tab **Import** di bagian atas.
   - Klik **Choose File**, pilih `C:\xampp\htdocs\API_WA\database.sql`, lalu tekan tombol **Import**.
   - Database **`api_wa_fonnte`** beserta tabel **`users`** dan **`log_whatsapp`** akan otomatis dibuat lengkap dengan 5 akun contoh.
4. **Akses Aplikasi**:
   Buka browser dan kunjungi: `http://localhost/API_WA/`

## 2. Panduan Menghubungkan WhatsApp Pengirim ke Fonnte
1. Kunjungi situs resmi [https://fonnte.com](https://fonnte.com) dan buat akun atau login.
2. Masuk ke menu **Device** pada dashboard Fonnte, lalu klik **Add Device** dan masukkan nomor WhatsApp yang akan dijadikan pengirim notifikasi.
3. Klik tombol **Connect** / **Scan QR** pada perangkat tersebut.
4. Buka aplikasi WhatsApp di ponsel Anda -> ketuk **Perangkat Tertaut (Linked Devices)** -> **Tautkan Perangkat**, lalu pindai kode QR yang tampil di dashboard Fonnte.
5. Tunggu hingga status perangkat di dashboard Fonnte berubah menjadi **Connected**.

## 3. Panduan Konfigurasi Token Fonnte
1. Pada dashboard Fonnte menu **Device**, salin **Token** milik perangkat yang sudah berstatus *Connected*.
2. Buka file `C:\xampp\htdocs\API_WA\config\fonnte.php` menggunakan text editor (VS Code / Notepad++).
3. Ganti nilai `FONNTE_TOKEN` dengan token asli Anda:
   ```php
   define('FONNTE_TOKEN', 'ISI_TOKEN_ASLI_FONNTE_ANDA_DI_SINI');
   define('FONNTE_URL', 'https://api.fonnte.com/send');
   define('FONNTE_COUNTRY_CODE', '62');
   define('FONNTE_TIMEOUT', 20);
   define('FONNTE_TEST_MODE', false);
   ```
4. **Mode Pengujian Tanpa Token**:
   Jika `FONNTE_TOKEN` belum diisi (masih berisi placeholder default), aplikasi otomatis berjalan dalam **Mode Pengujian**. Registrasi pengguna tetap berhasil disimpan ke database, namun sistem mencatat status WhatsApp sebagai **`Pending`** dengan keterangan bahwa pesan belum dikirim ke WhatsApp sungguhan.
5. **Keamanan Repository GitHub**:
   File `config/fonnte.php` sudah dimasukkan ke dalam `.gitignore` sehingga token rahasia tidak akan ikut terunggah saat melakukan `git push`.

## 4. Data Akun Pengujian Awal (Tersedia di `database.sql`)
- `andi.pratama@example.com` | No. WA: `6281234567801` | Password: `password`
- `sinta.maharani@example.com` | No. WA: `6281234567802` | Password: `password`
- `bagus.setiawan@example.com` | No. WA: `6281234567803` | Password: `password`
- `rina.kusuma@example.com` | No. WA: `6281234567804` | Password: `password`
- `dimas.saputra@example.com` | No. WA: `6281234567805` | Password: `password`
