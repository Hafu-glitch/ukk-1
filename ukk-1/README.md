# DOKUMENTASI APLIKASI PARKIR
## FR.IA.02 - Tugas Praktik Demonstrasi | Pemrogram Junior

---

## A. DESKRIPSI PROGRAM

**Nama Aplikasi:** ParkingApp - Sistem Manajemen Parkir  
**Teknologi:** PHP Native, MySQL, HTML/CSS/JS  
**Database:** `db_ukk_siswa_parking`

Aplikasi parkir berbasis web dengan 3 level pengguna: **Admin**, **Petugas**, dan **Owner**.

---

## B. STRUKTUR FOLDER

```
parking_app/
├── index.php               ← Halaman Login
├── logout.php              ← Proses Logout
├── database.sql            ← Script SQL database
├── config/
│   └── koneksi.php         ← Konfigurasi database
├── includes/
│   ├── functions.php       ← Fungsi & prosedur umum
│   ├── header.php          ← Template header
│   └── footer.php          ← Template footer
├── admin/
│   ├── dashboard.php       ← Dashboard admin
│   ├── user.php            ← CRUD User
│   ├── tarif.php           ← CRUD Tarif Parkir
│   ├── area.php            ← CRUD Area Parkir
│   ├── kendaraan.php       ← CRUD Kendaraan
│   └── log.php             ← Log Aktivitas
├── petugas/
│   ├── dashboard.php       ← Dashboard petugas
│   ├── transaksi.php       ← Transaksi masuk/keluar + struk
│   └── kendaraan_aktif.php ← Monitor kendaraan parkir
├── owner/
│   ├── dashboard.php       ← Dashboard owner + grafik
│   └── rekap.php           ← Rekap transaksi (filter waktu)
└── assets/
    ├── css/style.css       ← Stylesheet utama
    └── js/script.js        ← JavaScript
```

---

## C. SKEMA DATABASE

### Tabel: `tb_ukk_siswa_user`
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id_user | INT PK AUTO | ID user |
| nama_lengkap | VARCHAR(50) | Nama lengkap |
| username | VARCHAR(50) UNIQUE | Username login |
| password | VARCHAR(100) | Password MD5 |
| role | ENUM('admin','petugas','owner') | Level akses |
| status_aktif | TINYINT(1) | 1=aktif, 0=nonaktif |

### Tabel: `tb_ukk_siswa_tarif`
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id_tarif | INT PK AUTO | ID tarif |
| jenis_kendaraan | ENUM('motor','mobil','lainnya') | Jenis |
| tarif_per_jam | DECIMAL(10,0) | Tarif per jam (Rp) |

### Tabel: `tb_ukk_siswa_area_parkir`
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id_area | INT PK AUTO | ID area |
| nama_area | VARCHAR(50) | Nama area |
| kapasitas | INT(5) | Total kapasitas slot |
| terisi | INT(5) | Jumlah terisi |

### Tabel: `tb_ukk_siswa_kendaraan`
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id_kendaraan | INT PK AUTO | ID kendaraan |
| plat_nomor | VARCHAR(15) | Plat nomor |
| jenis_kendaraan | VARCHAR(20) | Jenis |
| warna | VARCHAR(20) | Warna kendaraan |
| pemilik | VARCHAR(100) | Nama pemilik |
| id_user | INT FK | Relasi ke user |

### Tabel: `tb_ukk_siswa_transaksi`
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id_parkir | INT PK AUTO | ID transaksi |
| id_kendaraan | INT FK | Relasi kendaraan |
| waktu_masuk | DATETIME | Waktu kendaraan masuk |
| waktu_keluar | DATETIME | Waktu kendaraan keluar |
| id_tarif | INT FK | Relasi tarif |
| durasi_jam | INT(5) | Durasi parkir (jam) |
| biaya_total | DECIMAL(10,0) | Total biaya |
| status | ENUM('masuk','keluar') | Status transaksi |
| id_user | INT FK | Petugas yang input |
| id_area | INT FK | Area parkir |

### Tabel: `tb_ukk_siswa_log_aktivitas`
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id_log | INT PK AUTO | ID log |
| id_user | INT FK | User yang beraktivitas |
| aktivitas | VARCHAR(100) | Deskripsi aktivitas |
| waktu_aktivitas | DATETIME | Waktu aktivitas |

---

## D. DOKUMENTASI FUNGSI & PROSEDUR

### `koneksi()` → mysqli
**Input:** - (menggunakan konstanta DB_*)  
**Proses:** Membuat koneksi mysqli ke database  
**Output:** Object koneksi mysqli

### `cekLogin()`
**Input:** $_SESSION  
**Proses:** Cek apakah user sudah login  
**Output:** Redirect ke login jika belum

### `cekRole(array $role_diizinkan)`
**Input:** Array role yang diperbolehkan  
**Proses:** Cek role user vs role yang diizinkan  
**Output:** Redirect jika tidak sesuai

### `logAktivitas(int $id_user, string $aktivitas)`
**Input:** ID user, string aktivitas  
**Proses:** INSERT ke tabel log_aktivitas  
**Output:** -

### `formatRupiah(int $angka)` → string
**Input:** Angka integer  
**Proses:** `number_format` dengan format Indonesia  
**Output:** String "Rp 10.000"

### `hitungDurasi(string $masuk, string $keluar)` → int
**Input:** Datetime masuk & keluar  
**Proses:** `ceil((keluar - masuk) / 3600)`, minimal 1 jam  
**Output:** Integer jumlah jam

### `hitungBiaya(int $durasi, int $tarif)` → int
**Input:** Durasi jam, tarif per jam  
**Proses:** `durasi × tarif`  
**Output:** Total biaya

### `bersihkan(string $data)` → string
**Input:** Raw string dari user  
**Proses:** trim → stripslashes → htmlspecialchars  
**Output:** String bersih

### `getTarif()` → array
**Input:** -  
**Proses:** SELECT semua tarif, LIMIT 10  
**Output:** Array of tarif rows

### `getTarifByJenis(string $jenis)` → array|null
**Input:** Jenis kendaraan  
**Proses:** SELECT tarif WHERE jenis_kendaraan = ?  
**Output:** Row tarif atau null

### `getArea()` → array
**Input:** -  
**Proses:** SELECT semua area parkir, LIMIT 20  
**Output:** Array of area rows

---

## E. FLOWCHART

### Proses Login
```
START → Input Username & Password
      → Validasi empty? → YA → Tampil error
      → Query ke DB (MD5 password)
      → User ditemukan & aktif? → TIDAK → Tampil error
      → Simpan $_SESSION (id, nama, role)
      → Log aktivitas
      → Redirect ke dashboard sesuai role → END
```

### Proses Transaksi Masuk
```
START → Input Plat Nomor, Jenis, Area
      → Cek apakah plat masih parkir? → YA → Tampil error
      → Cek kendaraan di DB → Ada? → Gunakan id_kendaraan
                                   → Tidak? → INSERT kendaraan baru
      → Get tarif berdasarkan jenis kendaraan
      → INSERT transaksi (waktu_masuk = NOW, status = 'masuk')
      → UPDATE area: terisi + 1
      → Log aktivitas → Tampil sukses → END
```

### Proses Transaksi Keluar + Cetak Struk
```
START → Pilih kendaraan (id_parkir)
      → GET data transaksi + kendaraan + tarif
      → waktu_keluar = NOW()
      → durasi = ceil((keluar - masuk) / 3600), min 1
      → biaya = durasi × tarif_per_jam
      → UPDATE transaksi: waktu_keluar, durasi, biaya, status='keluar'
      → UPDATE area: terisi - 1
      → Log aktivitas
      → Tampil struk parkir → Tombol Cetak (window.print()) → END
```

---

## F. FITUR APLIKASI

| Fitur | Admin | Petugas | Owner |
|-------|:-----:|:-------:|:-----:|
| Login | ✅ | ✅ | ✅ |
| Logout | ✅ | ✅ | ✅ |
| CRUD User | ✅ | | |
| CRUD Tarif Parkir | ✅ | | |
| CRUD Area Parkir | ✅ | | |
| CRUD Kendaraan | ✅ | | |
| Akses Log Aktivitas | ✅ | | |
| Transaksi Masuk | | ✅ | |
| Cetak Struk Parkir | | ✅ | |
| Monitor Kendaraan Aktif | | ✅ | |
| Dashboard + Grafik | | | ✅ |
| Rekap Transaksi (filter waktu) | | | ✅ |

---

## G. CARA INSTALASI

1. Copy folder `parking_app` ke `htdocs` (XAMPP) atau `www` (WAMP)
2. Buka phpMyAdmin → Import file `database.sql`
3. Sesuaikan `config/koneksi.php` jika perlu
4. Buka browser: `http://localhost/parking_app/`
5. Login dengan akun default:
   - Admin: `admin` / `admin123`
   - Petugas: `petugas` / `petugas123`
   - Owner: `owner` / `owner123`

---

## H. LAPORAN EVALUASI SINGKAT

### Fitur yang Berjalan Baik:
- Login/Logout dengan session dan validasi role
- CRUD lengkap: User, Tarif, Area, Kendaraan
- Transaksi masuk/keluar dengan kalkulasi biaya otomatis
- Cetak struk menggunakan `window.print()`
- Log aktivitas otomatis setiap aksi penting
- Rekap transaksi dengan filter: hari/minggu/bulan/custom
- Dashboard dengan statistik real-time
- Grafik pendapatan 7 hari (owner)

### Bug yang Diketahui:
- Jika jam server tidak sesuai timezone, waktu parkir bisa tidak akurat
  → **Solusi:** Tambahkan `date_default_timezone_set('Asia/Jakarta')` di koneksi.php

### Rencana Pengembangan:
- Tambah fitur laporan export ke PDF/Excel
- Implementasi AJAX untuk update data real-time
- Notifikasi jika area parkir hampir penuh
- Sistem langganan/member parkir
- QR Code pada struk parkir

---

*Dibuat untuk keperluan Uji Kompetensi Keahlian (UKK) - Pemrogram Junior*
