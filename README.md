# KasAman - Pusat Kendali Arus Kas Pribadi (PHP)

Aplikasi web manajemen keuangan pribadi berbasis PHP lengkap dengan sistem masuk/daftar akun, arus kas harian, grafik tren bulanan, utang & piutang, tagihan bulanan, tabungan berbasis tujuan (*goal pockets*), strategi manajemen uang, serta cadangan data portabel antar perangkat.

## Fitur Utama
1. **Sistem Akun & Keamanan**: Masuk, daftar akun baru, ganti kata sandi, pengaturan profil/saldo, proteksi CSRF, *strict session cookie* (tahan 7 hari), *hashing* kata sandi (`password_hash`), serta pembatasan percobaan masuk (*rate limiting* per IP dan email).
2. **Dashboard Uang Aman Dipakai & Grafik Tren**: Menghitung sisa dana yang benar-benar aman dibelanjakan setelah dikurangi tagihan belum lunas, cicilan utang bulan ini, dan target tabungan, lengkap dengan **Skor Kesehatan Kas (0–100)**, bar proporsi saldo, **grafik tren arus kas 6 bulan**, serta formulir catat transaksi cepat.
3. **Arus Kas Harian**: Pencatatan pemasukan dan pengeluaran harian berkategori, ringkasan pengeluaran terbesar bulan berjalan, pencarian & filter transaksi, serta opsi penyesuaian saldo kas otomatis.
4. **Utang & Piutang**: Pemisahan utang dan piutang, pencatatan cicilan sebagian (*partial payment*) dengan riwayat pembayaran yang bisa dibatalkan jika keliru, ubah data catatan, filter & pencarian, normalisasi nomor WhatsApp (`08...` ke `628...`), serta **Generator Pesan Pengingat WhatsApp** dengan 3 gaya bahasa.
5. **Tagihan Bulanan**: Status jatuh tempo otomatis, reset otomatis saat berganti bulan kalender, filter status, ubah tagihan, serta perhitungan **total biaya langganan per tahun**.
6. **Tabungan Bulanan (Goal Pockets)**: Kalkulator setoran wajib bulanan otomatis, tombol setor/tarik cepat dengan riwayat mutasi yang bisa dibatalkan, estimasi bulan selesai, ubah target kantong, dan pelacakan ketahanan dana darurat.
7. **Strategi Manajemen Uang**:
   - Kalkulator alokasi pemasukan (50/30/20, 60/20/20, Mode Freelance, Fokus Bebas Utang).
   - Simulator pelunasan utang **Snowball vs Avalanche** langsung dari data utang aktif.
   - Simulator **"Boleh Beli Nggak?"** dengan pilihan tenor cicilan dan simulasi bunga *paylater* per bulan.
8. **Sinkronisasi Progress & Ekspor**: Cadangan Progress penuh dalam format **JSON** (bisa diunduh dan dipulihkan lintas perangkat di menu **Pengaturan Akun**), Ekspor Laporan **CSV** (aman dari *CSV formula injection*), Mode Gelap (*Dark Mode*), Mode Privasi, input nominal bertitik ribuan otomatis (`1.500.000`), serta dukungan pemasangan PWA di layar utama HP.

## Akun Demo Siap Pakai
Saat pertama kali dijalankan, sistem otomatis membuat akun demo beserta contoh data:
- **Email**: `demo@kasaman.id`
- **Kata Sandi**: `demo1234`

---

## Cara Upload ke GitHub (Aman Tanpa Membocorkan Data)

File `.gitignore` sudah disiapkan agar database pribadi (`data/*.sqlite`) dan file rahasia (`.env`) **tidak ikut terunggah** ke GitHub.

1. Buat repository kosong baru di GitHub (tanpa mencentang README/.gitignore).
2. Buka terminal di folder `C:\xampp\htdocs\kasaman`, lalu jalankan:
   ```bash
   git config user.name "Nama Kamu"
   git config user.email "email@kamu.com"
   git add .
   git commit -m "Rilis awal KasAman"
   git branch -M main
   git remote add origin https://github.com/USERNAME/NAMA-REPO.git
   git push -u origin main
   ```

---

## Cara Menjalankan di HP Agar Progress Tidak Hilang

> **Penting:** GitHub hanya menyimpan **kode aplikasi**, bukan isi database pribadi. Jika aplikasi di-hosting memakai SQLite di container gratis tanpa penyimpanan permanen (*ephemeral disk*), data akan tereset saat server restart. Gunakan salah satu dari tiga cara di bawah agar progress tetap aman:

### Opsi A: Hosting Online + Database MySQL Cloud (Sinkron Real-Time PC & HP)
Cara ini paling nyaman karena HP dan PC langsung membaca **satu database online yang sama**.
1. Siapkan database MySQL gratis (misalnya **TiDB Cloud**, **Aiven**, **Railway MySQL**, atau **MySQL bawaan cPanel/shared hosting**).
2. Hubungkan repository GitHub ke layanan hosting PHP/Docker (misalnya **Railway**, **Render**, **Koyeb**, atau cPanel).
   - Proyek ini sudah menyertakan `Dockerfile`, `composer.json`, dan pembacaan Environment Variables di `config.php`.
3. Isi Environment Variables di panel hosting (lihat contoh di `.env.example`):
   - `DB_DRIVER=mysql`
   - `MYSQL_HOST=...`
   - `MYSQL_PORT=3306`
   - `MYSQL_DB=...`
   - `MYSQL_USER=...`
   - `MYSQL_PASS=...`
   - `MYSQL_SSL=true` *(jika penyedia cloud mewajibkan SSL)*
4. Tabel database otomatis dibuat saat kunjungan pertama (atau impor `database.sql` jika memakai phpMyAdmin).
5. Buka URL hosting dari HP maupun PC — setiap progress yang dicatat di HP langsung muncul di PC, dan sebaliknya.

### Opsi B: Akses XAMPP PC dari HP via Wi-Fi yang Sama
Jika dipakai di rumah tanpa biaya hosting:
1. Pastikan HP dan PC terhubung ke jaringan Wi-Fi yang sama dan Apache XAMPP menyala.
2. Buka alamat IP lokal PC dari browser HP (contoh: `http://192.168.1.25/kasaman` — sesuaikan dengan IPv4 PC).
3. Jika halaman tidak terbuka dari HP, izinkan **Apache HTTP Server / port 80** di Windows Defender Firewall untuk jaringan Private.
4. Semua data tersimpan di satu tempat (`data/kasaman.sqlite` di PC) sehingga progress antara PC dan HP tetap sama.

### Opsi C: Cadangan Progress Portabel (JSON)
Jika kamu berpindah dari XAMPP PC ke hosting online, atau menjalankan PHP lokal di HP (misalnya lewat Termux):
1. Buka menu **Pengaturan Akun** &rarr; klik **Unduh Cadangan Progress (JSON)**.
2. Di perangkat atau hosting tujuan, masuk ke akunmu, buka **Pengaturan Akun**, unggah file `.json` tersebut pada bagian **Pulihkan Progress**, lalu klik **Pulihkan Cadangan**.
3. Seluruh saldo, utang/piutang, tagihan, kantong tabungan, transaksi harian, dan riwayat mutasi kembali utuh.

### Memasang KasAman di Layar Utama HP (Seperti Aplikasi)
Saat membuka KasAman di Chrome (Android) atau Safari (iPhone):
- **Android (Chrome):** ketuk ikon menu titik tiga &rarr; pilih **Tambahkan ke layar utama / Install app**.
- **iPhone (Safari):** ketuk tombol **Bagikan (Share)** &rarr; pilih **Add to Home Screen**.

---

## Cara Menjalankan di Komputer Lokal

### Opsi 1: Langsung Jalan (SQLite)
1. Salin folder `kasaman/` ke `htdocs/` (XAMPP) atau `www/` (Laragon), lalu akses `http://localhost/kasaman`.
2. Atau jalankan lewat terminal: `php -S localhost:8000` lalu buka `http://localhost:8000`.

### Opsi 2: MySQL / MariaDB Lokal (XAMPP / phpMyAdmin)
1. Impor `database.sql` di phpMyAdmin (atau buat database `kasaman_db`).
2. Salin `.env.example` menjadi `.env`, atur `DB_DRIVER=mysql` dan kredensial MySQL-mu.
