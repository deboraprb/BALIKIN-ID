# balikin.id

**balikin.id** adalah platform *Lost & Found* berbasis web untuk membantu pengguna melaporkan, mencari, mencocokkan, dan mengklaim barang hilang maupun barang temuan secara aman dan terverifikasi.

Dibangun menggunakan **Laravel 13**, **MySQL**, **Vite**, **Bootstrap 5**, **Leaflet (OpenStreetMap)**, **Google OAuth**, dan **Google Gemini API**.

---
Anggota:
1.     Debora Angelika Purba	 (25051204051)
2.     Bintang Rajendra Dhifa 	 (25051204130)
3.     Dimas Giovanni Trisetyanto 	 (25051204168)
4.     M. Zakariyah Adi Kusuma	 (25051204178)

## Fitur Utama

### Pengguna (Publik & Terdaftar)
- **Autentikasi & Profil:** Registrasi dan login menggunakan email/username atau akun **Google OAuth**, serta pengelolaan profil dan kata sandi.
- **Laporan Barang Hilang & Temuan:** Buat, ubah, dan kelola laporan lengkap dengan kategori, warna, foto, titik koordinat peta (*Leaflet/OpenStreetMap*), serta detail identifikasi privat terenkripsi.
- **Pencarian & Filter:** Cari laporan berdasarkan kata kunci, tipe laporan (hilang/temuan), kategori, lokasi, warna, dan rentang tanggal kejadian.
- **SmartMatch:** Rekomendasi kecocokan otomatis antara laporan barang hilang dan barang temuan.
- **Klaim & Serah Terima:** Ajukan klaim kepemilikan/penemuan dengan bukti terenkripsi, pantau status verifikasi, konfirmasi serah terima, dan terima notifikasi di dalam aplikasi.
- **Pelaporan Konten (Flag):** Laporkan postingan yang tidak pantas atau mencurigakan untuk ditinjau admin.
- **Asisten AI (Chatbot):** Chatbot berbasis Gemini API untuk membantu mencari barang publik dan melihat statistik laporan tanpa mengekspos data pribadi pelapor.

### Administrator
- **Dashboard & Log Aktivitas:** Ringkasan statistik sistem dan riwayat audit aktivitas.
- **Moderasi Laporan & Flag:** Verifikasi publikasi/penolakan laporan, arsip laporan, serta penanganan laporan pelanggaran.
- **Verifikasi Klaim:** Tinjau bukti kepemilikan terenkripsi, setujui/tolak klaim, dan konfirmasi penyelesaian serah terima.
- **Manajemen SmartMatch, Kategori & Pengguna:** Jalankan pemindaian kecocokan, kelola daftar kategori barang, dan atur status akun pengguna.

---

## Cara Menjalankan

### Prasyarat
- PHP `>= 8.3` (dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `xml`)
- Composer
- Node.js (v20.19+ / v22+) & npm
- MySQL / MariaDB
- Git

### Langkah Setup
1. **Clone repository**
   ```bash
   git clone https://github.com/deboraprb/balikin.id
   cd balikin.id
   ```

2. **Install dependencies**
   ```bash
   composer install
   npm install
   ```

3. **Konfigurasi environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan konfigurasi database di file `.env` (buat database `balikin_id` di MySQL/MariaDB).  
   *(Opsional)* Isi `GEMINI_API_KEY` untuk mengaktifkan Chatbot AI, serta `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, dan `GOOGLE_REDIRECT_URI` untuk Login dengan Google.

4. **Migrasi database & symlink storage**
   ```bash
   php artisan migrate
   php artisan storage:link
   ```

5. **Jalankan aplikasi**
   Jalankan pada dua terminal terpisah:
   ```bash
   php artisan serve
   ```
   ```bash
   npm run dev
   ```

Aplikasi dapat diakses di **`http://localhost:8000`**.
