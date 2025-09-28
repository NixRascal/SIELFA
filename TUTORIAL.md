# Tutorial Penggunaan Sistem Informasi Kepuasan Layanan Fakultas

## 🚀 Cara Menjalankan Aplikasi

### 1. Jalankan Server
```bash
# Masuk ke direktori project
cd si-kepuasan-layanan

# Jalankan server Laravel
php artisan serve
```

Aplikasi akan berjalan di: `http://localhost:8000`

### 2. Login Admin
- Buka: `http://localhost:8000/login`
- **Email**: `admin@faculty.ac.id`
- **Password**: `admin123`

---

## 📋 Panduan Penggunaan untuk Admin

### A. Dashboard Admin
Setelah login, Anda akan melihat dashboard dengan:
- **Statistik Sistem**: Total kuesioner, responden, dll
- **Kuesioner Terbaru**: 5 kuesioner terakhir yang dibuat
- **Responden Terbaru**: 10 responden terakhir
- **Distribusi Responden**: Berdasarkan jenis (mahasiswa, dosen, dll)

### B. Mengelola Kuesioner

#### Membuat Kuesioner Baru
1. Klik **"Buat Kuesioner Baru"** di dashboard
2. Isi informasi dasar:
   - **Judul**: Nama kuesioner
   - **Deskripsi**: Penjelasan singkat (opsional)
   - **Ikon**: Kode FontAwesome (contoh: `fas fa-star`)
   - **Target Responden**: Pilih jenis responden
   - **Periode**: Tanggal mulai dan selesai (opsional)

3. Tambah pertanyaan:
   - Klik **"Tambah Pertanyaan"**
   - Isi teks pertanyaan
   - Pilih jenis pertanyaan:
     - **Likert (1-5)**: Skala kepuasan
     - **Teks Bebas**: Jawaban naratif
     - **Pilihan Ganda**: Multiple choice
   - Atur kategori (contoh: "Layanan Akademik")
   - Centang jika wajib diisi

4. Klik **"Simpan Kuesioner"**

#### Mengedit Kuesioner
1. Di halaman **"Kelola Kuesioner"**, klik ikon edit (pensil)
2. Ubah informasi yang diperlukan
3. Klik **"Simpan Perubahan"**

#### Mengaktifkan/Menonaktifkan Kuesioner
- Klik tombol play/pause di daftar kuesioner
- Hanya kuesioner aktif yang muncul di halaman publik

### C. Melihat Laporan

#### Akses Laporan
1. Dari dashboard, klik **"Lihat Laporan"**
2. Atau navigasi ke **Reports** di menu

#### Jenis Laporan yang Tersedia

**1. Statistik Umum**
- Total responden dan pertanyaan
- Tingkat kelengkapan jawaban
- Distribusi jenis responden

**2. Trend Respons**
- Grafik respons 7 hari terakhir
- Berguna untuk monitoring aktivitas

**3. Analisis per Kategori**
- Rata-rata skor per kategori
- Level kepuasan (Sangat Puas, Puas, dll)
- Ranking kategori terbaik

**4. Detail per Pertanyaan**
- Distribusi jawaban Likert (grafik bar)
- Rata-rata skor dan level kepuasan
- Sample jawaban teks
- Response rate per pertanyaan

---

## 👥 Panduan untuk Responden

### Mengisi Survei
1. Buka halaman utama: `http://localhost:8000`
2. Pilih survei yang ingin diisi
3. Isi data responden:
   - Nama lengkap (wajib)
   - NPM (wajib untuk mahasiswa)
   - Email (opsional)
   - Jenis responden
   - Fakultas dan jurusan

4. Jawab semua pertanyaan:
   - **Skala Likert**: Pilih 1-5 sesuai tingkat persetujuan
   - **Teks**: Tulis jawaban naratif
   - **Pilihan Ganda**: Pilih salah satu opsi

5. Klik **"Kirim Survei"**

### Penting untuk Responden
- Setiap orang hanya bisa mengisi survei **satu kali**
- Sistem akan mencegah pengisian berulang berdasarkan NPM atau kombinasi nama+email
- Jawaban bersifat **anonim** dan rahasia

---

## 🎨 Fitur-Fitur Unggulan

### 1. **Responsive Design**
- Tampilan optimal di desktop, tablet, dan mobile
- Modern gradient background
- Smooth animations

### 2. **Real-time Statistics**
- Dashboard yang update otomatis
- Monitoring respons real-time

### 3. **Advanced Analytics**
- Chart.js untuk visualisasi data
- Multiple chart types (line, bar, doughnut)
- Color-coded satisfaction levels

### 4. **Smart Validation**
- Duplicate prevention
- Required field validation
- Data type validation

### 5. **Category-based Analysis**
- Otomatis grup pertanyaan per kategori
- Ranking kategori berdasarkan skor
- Detailed breakdown per kategori

---

## 📊 Interpretasi Hasil

### Skala Likert
- **1 = Sangat Tidak Setuju**
- **2 = Tidak Setuju**
- **3 = Netral**
- **4 = Setuju**
- **5 = Sangat Setuju**

### Level Kepuasan
- **4.5 - 5.0**: Sangat Puas (Hijau)
- **3.5 - 4.4**: Puas (Biru)
- **2.5 - 3.4**: Netral (Kuning)
- **1.5 - 2.4**: Tidak Puas (Orange)
- **1.0 - 1.4**: Sangat Tidak Puas (Merah)

### Tips Analisis
1. **Fokus pada kategori dengan skor rendah** untuk improvement
2. **Baca sample jawaban teks** untuk insight kualitatif
3. **Monitor trend respons** untuk melihat engagement
4. **Bandingkan antar periode** jika ada survei berkala

---

## 🔧 Troubleshooting

### Masalah Umum

**Q: Tidak bisa login admin**
A: Pastikan menggunakan email `admin@faculty.ac.id` dan password `admin123`

**Q: Responden tidak bisa submit survei**
A: Cek apakah sudah mengisi semua field wajib dan survei masih aktif

**Q: Grafik tidak muncul**
A: Pastikan koneksi internet untuk loading Chart.js library

**Q: Data tidak muncul di laporan**
A: Pastikan ada responden yang sudah mengisi survei

### Reset Data (Jika Diperlukan)
```bash
# Reset database dan reload sample data
php artisan migrate:fresh
php artisan db:seed --class=AdminUserSeeder
php artisan db:seed --class=SampleQuestionnaireSeeder
php artisan db:seed --class=SampleResponseSeeder
```

---

## 📞 Support

Jika mengalami masalah atau butuh bantuan:
1. Cek dokumentasi di `README.md`
2. Review kode di direktori `app/` dan `resources/views/`
3. Check Laravel logs di `storage/logs/`

---

**Sistem Informasi Kepuasan Layanan Fakultas** - Dirancang untuk memudahkan evaluasi dan peningkatan kualitas layanan fakultas secara berkelanjutan.
