# BloomStock — Sistem Manajemen Inventory

Aplikasi web **Sistem Manajemen Inventory** modern berbasis **Laravel 12**, **Tailwind CSS v4**, **Chart.js**, dan **SQLite** (mendukung juga MySQL) dengan tema warna lembut **soft pink (`#F472B6`) ke peach/coral (`#FB923C`)** di atas latar putih bersih dan cream tipis (`#FFFBF7`).

---

## Fitur & Daftar Modul

### Tahap 1 — Autentikasi & Dashboard
1. **Login & Autentikasi**: Halaman login (email & password, toggle tampilkan sandi, *Ingat sesi saya*), lupa & atur ulang kata sandi (`forgot-password` / `reset-password`), pop-up konfirmasi logout, dan pembatasan akses berbasis peran (`Admin`, `Manajer`, `Petugas Gudang`, `Pengguna`).
2. **Dashboard**: 4 kartu ringkasan (*Total Barang*, *Barang Masuk*, *Barang Keluar*, *Stok Minimum*), grafik batang transaksi per periode interaktif (`7 Hari`, `30 Hari`, `6 Bulan`, `12 Bulan`), ringkasan hak akses role, ekspor ringkasan CSV (Admin & Manajer), dan tabel aktivitas terbaru.

### Tahap 2 — Master Data CRUD & Audit Trail
3. **Manajemen Pengguna** *(Khusus Admin)*: CRUD pengguna (nama, email, role, departemen, password, status aktif/nonaktif) dengan pencarian & filter.
4. **Master Data Barang + Kartu Stok**: CRUD barang (kode SKU, nama, kategori, satuan, stok, stok minimum, lokasi) serta halaman **Kartu Stok** dengan saldo awal, masuk, keluar, dan saldo berjalan.
5. **Kategori Barang**: CRUD kode, nama, dan keterangan kategori (dengan proteksi hapus bila masih digunakan barang).
6. **Satuan Barang**: CRUD nama satuan dan singkatan (`pcs`, `box`, `unit`, `liter`, `kg`, `rim`, `botol`, `roll`).
7. **Data Supplier**: CRUD nama, telepon, email, dan alamat supplier.
8. **Data Lokasi / Gudang**: CRUD gudang, rak, nama lokasi/zona, dan kapasitas penyimpanan.

### Tahap 3 — Transaksi & Manajemen Stok
9. **Transaksi Barang Masuk**: Input tanggal, supplier, barang, jumlah, dan catatan; otomatis menambah stok barang dan mencatat mutasi kartu stok.
10. **Transaksi Barang Keluar**: Alur persetujuan bertingkat — *Pengguna* mengajukan permintaan → *Manajer* menyetujui atau menolak → *Petugas Gudang* memproses pengeluaran bila stok mencukupi (otomatis mengurangi stok dan mencatat riwayat).
11. **Manajemen Stok**: Tabel pemantauan stok tersedia, stok minimum, status **Aman** / **Menipis**, filter kategori/lokasi/status, dan tautan ke Kartu Stok.
12. **Stock Opname**: Input stok fisik, hitung selisih otomatis terhadap stok sistem, catatan, persetujuan/penolakan penyesuaian oleh Manajer, serta pembaruan stok otomatis.

### Tahap 4 — Laporan, Notifikasi, Pengaturan & Audit Log
13. **Laporan**: Filter jenis laporan (*Barang Masuk*, *Barang Keluar*, *Stok Barang*, *Stock Opname*) dan periode awal/akhir, kartu ringkasan total, tabel rincian, tombol **Export Excel / CSV** (UTF-8 BOM), dan halaman **Cetak / PDF**.
14. **Notifikasi**: Pusat notifikasi peringatan stok di bawah batas minimum dan pemberitahuan transaksi baru, dukungan tandai sudah dibaca (satuan maupun semua sekaligus).
15. **Pengaturan Sistem** *(Khusus Admin)*: Profil organisasi (nama, email, telepon, alamat), batas stok minimum default, zona waktu sistem (`Asia/Jakarta`, `Asia/Makassar`, `Asia/Jayapura`, `UTC`), dan tombol **Unduh Backup Database**.
16. **Audit Log** *(Read-Only untuk Admin & Manajer)*: Pencatatan otomatis aktivitas `login`, `created`, `updated`, `deleted`, dan `backup` ke tabel `audit_logs`, lengkap dengan filter pengguna, aksi, tanggal, dan detail payload sebelum/sesudah.

---

## Persyaratan Sistem

- PHP `>= 8.2` (dengan ekstensi `pdo_sqlite` atau `pdo_mysql`, `mbstring`, `openssl`)
- Composer `>= 2.x`
- Node.js `>= 20.x` & npm

---

## Cara Instalasi

1. **Clone repositori & masuk ke direktori proyek**
   ```bash
   git clone <url-repositori-anda> inventory-app
   cd inventory-app
   ```

2. **Install dependensi PHP & JavaScript**
   ```bash
   composer install
   npm install
   ```

3. **Salin file konfigurasi lingkungan & generate app key**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   > Proyek secara default sudah siap dijalankan menggunakan **SQLite** (`DB_CONNECTION=sqlite`). Pastikan file `database/database.sqlite` tersedia (jika belum ada: `touch database/database.sqlite` di Linux/macOS atau `New-Item database/database.sqlite` di PowerShell).
   >
   > Jika ingin menggunakan **MySQL**, ubah `DB_CONNECTION=mysql` beserta `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`.

4. **Jalankan migrasi & seeder data dummy**
   ```bash
   php artisan migrate --seed
   ```

5. **Build aset frontend (Tailwind CSS & Chart.js)**
   ```bash
   npm run build
   ```

6. **Jalankan server pengembangan**
   ```bash
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000` di browser Anda.

---

## Akun Login Dummy (Seeder)

Semua akun dummy dibuat oleh `Database\Seeders\UserSeeder` dengan kata sandi default: **`Password123!`**

| Role | Nama | Email | Kata Sandi | Status |
| :--- | :--- | :--- | :--- | :--- |
| **Admin** | Raka Pratama | `admin@inventory.test` | `Password123!` | Aktif |
| **Manajer** | Nadia Kusuma | `manajer@inventory.test` | `Password123!` | Aktif |
| **Petugas Gudang** | Bima Santoso | `gudang@inventory.test` | `Password123!` | Aktif |
| **Petugas Gudang** | Dewi Lestari | `dewi.gudang@inventory.test` | `Password123!` | Aktif |
| **Pengguna** | Sinta Maharani | `pengguna@inventory.test` | `Password123!` | Aktif |
| **Pengguna (Nonaktif)** | Bagas Wijaya | `bagas.nonaktif@inventory.test` | `Password123!` | Nonaktif |

> **Catatan Reset Kata Sandi Lokal:** Secara default `.env` menggunakan `MAIL_MAILER=log`, sehingga tautan reset kata sandi dapat dilihat pada `storage/logs/laravel.log`.

---

## Pengujian Otomatis

Jalankan seluruh unit & feature test dengan perintah:

```bash
php artisan test
```

## Lisensi

Proyek ini dirilis dengan lisensi [MIT](https://opensource.org/licenses/MIT).
