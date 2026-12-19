# 📋 Dokumentasi Sistem Inventory Management

## 🎯 Tentang Sistem

**Inventory Management System** adalah aplikasi web modern untuk mengelola inventaris barang, peminjaman, dan tracking lokasi secara real-time. Sistem ini dibangun dengan teknologi Laravel + Vue.js + Inertia.js untuk memberikan pengalaman pengguna yang responsif dan intuitif.

### ✨ Fitur Utama

- 📦 **Manajemen Produk** - CRUD produk dengan kategori dan brand
- 🏢 **Multi-Location Tracking** - Tracking barang di berbagai lokasi
- 🔄 **Sistem Peminjaman** - Loan management dengan tracking real-time
- 👥 **Manajemen Peminjam** - Database peminjam dengan info lengkap
- 📊 **Kondisi Barang** - Tracking kondisi (Baik, Rusak, Maintenance, Hilang)
- 📱 **QR Code Scanner** - Scan QR untuk pencarian cepat
- 📈 **Laporan & Analytics** - Dashboard dan laporan lengkap
- 🔐 **Role-based Access** - Admin dan Staff dengan permission berbeda

---

## 🚀 Instalasi dan Setup

### 📋 Persyaratan Sistem

#### Server Requirements

- **PHP**: 8.2 atau lebih tinggi
- **Database**: MySQL 8.0+ atau SQLite
- **Web Server**: Apache/Nginx
- **Node.js**: 18.0+ (untuk development)
- **Composer**: Latest version

#### Extensions PHP yang Diperlukan

- BCMath PHP Extension
- Ctype PHP Extension
- cURL PHP Extension
- DOM PHP Extension
- Fileinfo PHP Extension
- JSON PHP Extension
- Mbstring PHP Extension
- OpenSSL PHP Extension
- PCRE PHP Extension
- PDO PHP Extension
- Tokenizer PHP Extension
- XML PHP Extension

### 🔧 Langkah Instalasi

#### 1. Download dan Extract

```bash
# Download source code dari repository
# Extract ke folder web server (htdocs/www/public_html)
```

#### 2. Install Dependencies

```bash
# Masuk ke folder project
cd inventory-management

# Install PHP dependencies
composer install

# Install Node.js dependencies
npm install
```

#### 3. Environment Configuration

```bash
# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate
```

#### 4. Database Setup

Edit file `.env` sesuai konfigurasi database Anda:

**Untuk MySQL:**

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=inventory_db
DB_USERNAME=root
DB_PASSWORD=your_password
```

**Untuk SQLite (Recommended untuk testing):**

```env
DB_CONNECTION=sqlite
# DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD tidak perlu
```

#### 5Migration & Seeding

```bash
# Buat database tables
php artisan migrate

# Isi data awal (brands, categories, locations, users)
php artisan db:seed

# Atau jalankan seeder spesifik
php artisan db:seed --class=AdminUserSeeder
```

#### 6. Build Frontend Assets

```bash
# Build untuk production
npm run build

# Atau untuk development
npm run dev
```

#### 7. Set Permissions (Linux/Mac)

```bash
# Set permission untuk storage dan cache
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

#### 8. Start Application

```bash
# Development server
php artisan serve

# Atau gunakan script yang disediakan
composer run dev
```

### 🌐 Akses Aplikasi

Setelah instalasi selesai, buka browser dan akses:

- **URL**: `http://localhost:8000` (atau sesuai konfigurasi server)
- **Admin Login**: `admin@inventory.com` / `admin123`
- **Staff Login**: `staff@inventory.com` / `staff123`

---

## 👤 Panduan Pengguna

### 🔐 Login dan Dashboard

#### Login

1. Buka aplikasi di browser
2. Masukkan email dan password
3. Klik "Login"
4. Sistem akan redirect ke dashboard sesuai role

#### Dashboard

- **Admin**: Akses penuh ke semua fitur
- **Staff**: Akses terbatas (tidak bisa hapus data dan kelola staff)

### 📦 Manajemen Produk

#### Menambah Produk Baru

1. **Masuk ke Menu Products**
    - Klik "Products" di sidebar
    - Klik tombol "Add Product"

2. **Isi Form Produk**
    - **Kategori**: Pilih dari dropdown (Computer, Electronics, dll)
    - **Brand**: Pilih dari dropdown (HP, Dell, Sony, dll)
    - **Nama Barang**: Masukkan nama produk
    - **Unit**: Satuan (Pcs, Box, Set, dll)
    - **Min Stock Alert**: Batas minimum stok
    - **Kondisi**: Pilih kondisi awal (Baik/Rusak/Maintenance/Hilang)

3. **Stock Transaction**
    - **Transaction Type**: Pilih "Stock In"
    - **Lokasi**: Pilih lokasi penyimpanan
    - **Quantity**: Masukkan jumlah stok awal

4. **Simpan**
    - Klik "Save Product"
    - SKU akan auto-generate
    - Inventory record akan otomatis dibuat

#### Mengedit Produk

1. Di halaman Products, klik icon "Edit" pada produk
2. Update informasi yang diperlukan
3. Klik "Save Changes"

#### Menghapus Produk

1. Klik icon "Delete" pada produk
2. Konfirmasi penghapusan
3. **Catatan**: Produk dengan loan aktif tidak bisa dihapus

### 👥 Manajemen Peminjam

#### Menambah Peminjam Baru

1. **Masuk ke Menu Borrowers**
    - Klik "Borrowers" di sidebar
    - Klik tombol "Add Borrower"

2. **Isi Data Peminjam**
    - **NPP**: Nomor Pegawai (unique)
    - **Nama Lengkap**: Nama peminjam
    - **Divisi**: Departemen/divisi
    - **Telepon**: Nomor kontak
    - **Email**: Email peminjam

3. **Simpan**
    - Klik "Save Borrower"

### 🔄 Sistem Peminjaman

#### Membuat Peminjaman Baru

1. **Masuk ke Menu Loans**
    - Klik "Loans" di sidebar
    - Klik tombol "Pinjam Barang"

2. **Pilih Barang**
    - Pilih produk dari dropdown
    - Sistem akan cek ketersediaan stok

3. **Pilih Peminjam**
    - Cari peminjam dengan search box
    - Pilih dari dropdown
    - Info peminjam akan ditampilkan

4. **Tentukan Lokasi**
    - **Lokasi Barang**: Dari mana barang diambil
    - **Lokasi Peminjam**: Di mana barang akan digunakan
    - Lokasi peminjam akan auto-fill sesuai lokasi barang

5. **Detail Peminjaman**
    - **Jumlah**: Masukkan quantity
    - **Catatan**: Opsional

6. **Submit**
    - Review informasi di information cards
    - Klik "Pinjam"
    - Stok akan otomatis berkurang

#### Mengembalikan Barang

1. **Lihat Loan Aktif**
    - Di halaman Loans, lihat tab "Sedang Dipinjam"
    - Klik tombol "Kembalikan" pada loan yang aktif

2. **Form Pengembalian**
    - **Kondisi Barang**: Pilih kondisi saat dikembalikan
        - ✅ **Baik**: Kondisi normal
        - ❌ **Rusak**: Perlu perbaikan
        - 🔧 **Maintenance**: Perlu maintenance
        - ❓ **Hilang**: Barang hilang/tidak kembali

3. **Lokasi Pengembalian**
    - Pilih lokasi di mana barang dikembalikan
    - Bisa sama atau berbeda dengan lokasi asal

4. **Catatan Return**
    - Tambahkan catatan jika diperlukan

5. **Submit Return**
    - Klik "Return Item"
    - Barang akan masuk ke inventory sesuai kondisi dan lokasi

### 📍 Tracking Lokasi Real-time

#### Status Lokasi Barang

Sistem akan menampilkan lokasi barang secara real-time:

1. **📦 Inventory** - Barang tersedia di gudang
    - Lokasi: Lokasi penyimpanan
    - Status: Tersedia untuk dipinjam

2. **🔄 Dipinjam** - Barang sedang dipinjam
    - Lokasi: Lokasi peminjam (di mana digunakan)
    - Detail: Dipinjam oleh siapa

3. **✅ Dikembalikan** - Barang baru dikembalikan
    - Lokasi: Lokasi pengembalian
    - Detail: Tanggal pengembalian

#### Distribusi Lokasi

Di halaman Products, kolom "Distribusi Lokasi" menampilkan:

- **Dropdown Detail**: Klik untuk melihat semua lokasi
- **Inventory**: 📦 X pcs (Tersedia)
- **Borrowed**: 🔄 Y pcs (Dipinjam oleh nama)

### 🏢 Manajemen Master Data

#### Brands (Merek)

1. Masuk ke menu "Brands"
2. Tambah brand baru dengan nama dan kode
3. Brand akan tersedia di form produk

#### Categories (Kategori)

1. Masuk ke menu "Categories"
2. Tambah kategori dengan nama, kode, dan tipe
3. Kategori akan tersedia di form produk

#### Locations (Lokasi)

1. Masuk ke menu "Locations"
2. Tambah lokasi dengan nama, kode, dan deskripsi
3. Lokasi akan tersedia di form inventory dan loan

### 📱 QR Code Scanner

#### Menggunakan QR Scanner

1. **Di halaman Products atau Loans**
    - Klik tombol "Scan QR"
    - Izinkan akses kamera
    - Arahkan kamera ke QR code produk

2. **Hasil Scan**
    - Sistem akan otomatis mencari produk
    - Produk akan ter-highlight jika ditemukan

#### Print QR Label

1. Di halaman Products, klik icon "Print" pada produk
2. QR label akan terbuka di tab baru
3. Print label dan tempel pada barang

### 📊 Laporan dan Analytics

#### Dashboard Analytics

- **Sedang Dipinjam**: Jumlah loan aktif
- **Peminjaman Hari Ini**: Loan baru hari ini
- **Pengembalian Hari Ini**: Return hari ini

#### Filter dan Pencarian

- **Search**: Cari berdasarkan nama, SKU, atau NPP
- **Filter Status**: All, Sedang Dipinjam, Sudah Dikembalikan
- **Filter Kategori**: Filter berdasarkan kategori produk
- **Filter Brand**: Filter berdasarkan merek

---

## ⚙️ Konfigurasi Lanjutan

### 🔧 Environment Variables

#### Aplikasi Dasar

```env
APP_NAME="Inventory Management"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com
```

#### Database Production

```env
DB_CONNECTION=mysql
DB_HOST=your-db-host
DB_PORT=3306
DB_DATABASE=inventory_production
DB_USERNAME=db_user
DB_PASSWORD=secure_password
```

#### Email Configuration (Opsional)

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_ENCRYPTION=tls
```

### 🔐 Security Settings

#### Password Policy

- Minimum 8 karakter
- Kombinasi huruf dan angka
- Ganti password default setelah instalasi

#### Session Configuration

```env
SESSION_LIFETIME=120  # 2 jam
SESSION_ENCRYPT=true
```

### 📁 File Storage

#### Upload Configuration

- **Max File Size**: 2MB (untuk gambar produk)
- **Allowed Types**: JPG, PNG, GIF
- **Storage Path**: `storage/app/public/products`

#### Backup Recommendations

- **Database**: Backup harian otomatis
- **Files**: Backup mingguan
- **Logs**: Rotate setiap 30 hari

---

## 🛠️ Troubleshooting

### ❌ Masalah Umum

#### 1. "500 Internal Server Error"

**Penyebab**: Permission atau konfigurasi salah
**Solusi**:

```bash
# Set permission
chmod -R 775 storage bootstrap/cache

# Clear cache
php artisan cache:clear
php artisan config:clear
php artisan view:clear
```

#### 2. "Database Connection Error"

**Penyebab**: Konfigurasi database salah
**Solusi**:

- Cek kredensial database di `.env`
- Pastikan database service berjalan
- Test koneksi: `php artisan migrate:status`

#### 3. "QR Scanner Tidak Berfungsi"

**Penyebab**: HTTPS required atau permission kamera
**Solusi**:

- Gunakan HTTPS untuk production
- Izinkan akses kamera di browser
- Cek console browser untuk error

#### 4. "Assets Tidak Load"

**Penyebab**: Frontend belum di-build
**Solusi**:

```bash
npm install
npm run build
```

#### 5. "Login Tidak Bisa"

**Penyebab**: User belum dibuat atau password salah
**Solusi**:

```bash
# Reset admin user
php artisan db:seed --class=AdminUserSeeder
```

### 🔍 Debug Mode

#### Enable Debug (Development Only)

```env
APP_DEBUG=true
LOG_LEVEL=debug
```

#### Check Logs

```bash
# View logs
tail -f storage/logs/laravel.log

# Clear logs
> storage/logs/laravel.log
```

### 📞 Support

#### Log Files Location

- **Application Logs**: `storage/logs/laravel.log`
- **Web Server Logs**: Check Apache/Nginx error logs
- **Database Logs**: Check MySQL/SQLite logs

#### Performance Optimization

```bash
# Optimize for production
php artisan optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## 📚 Referensi

### 🔗 Teknologi yang Digunakan

- **Backend**: Laravel 12 (PHP 8.2+)
- **Frontend**: Vue.js 3 + Inertia.js
- **Styling**: Tailwind CSS
- **Database**: MySQL/SQLite
- **Icons**: Lucide Vue
- **QR Scanner**: html5-qrcode

### 📖 Dokumentasi Tambahan

- [Laravel Documentation](https://laravel.com/docs)
- [Vue.js Guide](https://vuejs.org/guide/)
- [Inertia.js Documentation](https://inertiajs.com/)
- [Tailwind CSS](https://tailwindcss.com/docs)

### 🆔 Default Accounts

```
Admin Account:
Email: admin@inventory.com
Password: admin123
Role: Administrator (Full Access)

Staff Account:
Email: staff@inventory.com
Password: staff123
Role: Staff (Limited Access)
```

### 📋 Database Schema

- **products**: Data produk dan informasi dasar
- **inventories**: Stock per lokasi dan kondisi
- **loans**: Record peminjaman dan pengembalian
- **borrowers**: Data peminjam
- **locations**: Master lokasi
- **brands**: Master merek
- **categories**: Master kategori
- **stock_mutations**: Log perubahan stok
- **users**: User dan role management

---

## 🎉 Selamat!

Sistem Inventory Management Anda sudah siap digunakan!

**Langkah Selanjutnya:**

1. ✅ Login dengan akun admin
2. ✅ Setup master data (brands, categories, locations)
3. ✅ Tambah peminjam
4. ✅ Input produk dan stok awal
5. ✅ Mulai proses peminjaman
6. ✅ Monitor dashboard dan laporan

**Selamat mengelola inventory dengan lebih efisien! 📦✨**
