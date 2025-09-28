# Sistem Informasi Kepuasan Layanan Fakultas

Sistem informasi untuk survei kepuasan layanan di tingkat fakultas yang memungkinkan pengumpulan data kepuasan secara dinamis dan terstruktur.

## Fitur Utama

### 1. Dashboard Publik
- ✅ Menampilkan kartu (card) survei yang aktif
- ✅ Setiap survei memiliki ikon dan judul khusus
- ✅ Tampilan menarik dan responsif dengan Bootstrap
- ✅ Statistik dasar survei

### 2. Pengelolaan Kuesioner (Admin)
- ✅ Membuat, mengedit, dan menonaktifkan kuesioner
- ✅ Pertanyaan dapat ditambahkan secara dinamis
- ✅ Skala jawaban standar 1–5 (sangat tidak setuju hingga sangat setuju)
- ✅ Sub-kuesioner sesuai kategori layanan
- ✅ Pengaturan periode aktif survei

### 3. Sistem Responden
- ✅ Pengisian tanpa login (anonim)
- ✅ Validasi untuk mencegah pengisian berulang (NPM/nama+email)
- ✅ Target responden: mahasiswa, dosen, staf, alumni, stakeholder
- ✅ Form responsif dan user-friendly

### 4. Dashboard Admin
- ✅ Statistik lengkap (total kuesioner, responden, dll)
- ✅ Manajemen kuesioner dengan CRUD lengkap
- ✅ Monitoring responden terbaru
- ✅ Quick actions untuk aksi cepat

### 5. Sistem Autentikasi
- ✅ Login khusus untuk admin menggunakan Laravel Breeze
- ✅ Email verification dan password reset
- ✅ Session management yang aman

## Teknologi yang Digunakan

- **Backend**: Laravel 12.x
- **Frontend**: Bootstrap 5.3, FontAwesome 6.4
- **Database**: SQLite (default) / MySQL / PostgreSQL
- **Authentication**: Laravel Breeze
- **Styling**: Custom CSS dengan gradient modern

## Instalasi dan Setup

### Prasyarat
- PHP 8.2+
- Composer
- Node.js & NPM

### Langkah Instalasi

1. **Clone atau Download Project**
   ```bash
   # Jika dari Git
   git clone [repository-url]
   cd si-kepuasan-layanan
   ```

2. **Install Dependencies**
   ```bash
   composer install
   npm install && npm run build
   ```

3. **Setup Environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Setup Database**
   ```bash
   # Pastikan database sudah dibuat (jika menggunakan MySQL/PostgreSQL)
   php artisan migrate
   ```

5. **Create Admin User**
   ```bash
   php artisan db:seed --class=AdminUserSeeder
   ```

6. **Create Sample Data (Opsional)**
   ```bash
   php artisan db:seed --class=SampleQuestionnaireSeeder
   ```

7. **Run Application**
   ```bash
   php artisan serve
   ```

## 🚀 Quick Start

### Menjalankan Aplikasi
```bash
cd si-kepuasan-layanan
php artisan serve
```
Aplikasi akan berjalan di: `http://localhost:8000`

### Default Login Admin
- **Email**: admin@faculty.ac.id  
- **Password**: admin123

### Akses Cepat
- **Halaman Publik**: `http://localhost:8000` (daftar survei)
- **Admin Dashboard**: `http://localhost:8000/admin`
- **Login Admin**: `http://localhost:8000/login`

📖 **Panduan Lengkap**: Lihat file `TUTORIAL.md` untuk tutorial detail

## Struktur Database

### Tabel Utama

1. **questionnaires** - Data kuesioner
   - title, description, icon
   - target_respondent, is_active
   - start_date, end_date
   - created_by (foreign key ke users)

2. **questions** - Pertanyaan dalam kuesioner
   - questionnaire_id (foreign key)
   - question_text, question_type
   - category, order, is_required

3. **respondents** - Data responden
   - questionnaire_id (foreign key)
   - name, npm, email, respondent_type
   - faculty, department
   - session_token (untuk validasi duplikasi)

4. **responses** - Jawaban responden
   - respondent_id, question_id (foreign keys)
   - answer, likert_value

## URL Penting

### Halaman Publik
- `/` - Halaman utama dengan daftar survei aktif
- `/survey/{id}` - Halaman pengisian survei

### Panel Admin
- `/admin` - Dashboard admin
- `/admin/questionnaires` - Kelola kuesioner
- `/admin/questionnaires/create` - Buat kuesioner baru
- `/admin/reports` - Sistem pelaporan (dalam pengembangan)

## Fitur Keamanan

1. **Validasi Input** - Semua input divalidasi server-side
2. **CSRF Protection** - Laravel CSRF middleware aktif
3. **Session Management** - Secure session handling
4. **Duplicate Prevention** - Validasi NPM/email untuk mencegah double entry
5. **SQL Injection Protection** - Eloquent ORM dengan prepared statements

## Customization

### Mengubah Target Responden
Edit enum di migration `create_questionnaires_table.php` dan update controller validation.

### Menambah Tipe Pertanyaan
1. Tambah option di enum `question_type` dalam migration
2. Update validation di QuestionnaireController
3. Tambah handling di view `survey/show.blade.php`

### Mengubah Skala Likert
Edit array `$likertLabels` di model Response dan update view form.

## ✅ Fitur Lengkap yang Telah Implementasi

- ✅ **Sistem pelaporan dengan grafik** (Chart.js) - Line, Bar, Doughnut charts
- ✅ **Dashboard analytics yang detail** - Real-time statistics dan trend analysis
- ✅ **Category-based analysis** - Analisis per kategori dengan ranking
- ✅ **Response validation** - Duplicate prevention dan smart validation
- ✅ **Modern responsive UI** - Bootstrap 5.3 dengan gradient design
- ✅ **Sample data generators** - Realistic sample data untuk testing
- ✅ **AI-Powered Analysis** - Google Gemini untuk analisis feedback otomatis

## 🤖 AI-Powered Analysis (NEW!)

### Google Gemini Integration untuk Semua Tipe Pertanyaan
- **Analisis Komprehensif** - Likert Scale, Multiple Choice, Rating, dan Text
- **Analisis Sentimen Otomatis** - Deteksi positif/negatif/netral dengan scoring
- **Pattern Recognition** - Identifikasi tren distribusi dan preferensi
- **Smart Recommendations** - Saran spesifik berdasarkan tipe pertanyaan
- **Theme Detection** - Ekstraksi tema utama dari semua jenis respons
- **Multi-language Analysis** - Indonesia & English support
- **Intelligent Caching** - 24 jam cache untuk optimasi performa

### Setup AI Analysis
```bash
# 1. Dapatkan API key dari Google AI Studio
# https://aistudio.google.com/app/apikey

# 2. Tambahkan ke .env
GEMINI_API_KEY=your_api_key_here

# 3. Test koneksi
php artisan gemini:test
```

**📚 Dokumentasi Lengkap:**
- [`GEMINI_SETUP.md`](GEMINI_SETUP.md) - Setup dan konfigurasi detail
- [`GEMINI_ALL_TYPES.md`](GEMINI_ALL_TYPES.md) - Analisis semua tipe pertanyaan
- [`AI_PERFORMANCE_GUIDE.md`](AI_PERFORMANCE_GUIDE.md) - Optimasi performa AI analysis

## Todo / Pengembangan Lanjutan

- [x] Export data ke Excel/PDF ✅
- [x] Email notification untuk admin ✅  
- [x] Multi-language support ✅
- [x] API endpoints untuk integrasi ✅
- [x] Bulk import questions dari Excel ✅
- [x] AI-powered feedback analysis ✅
- [ ] Advanced user roles & permissions
- [ ] Real-time notifications
- [ ] Database backup automation

## Kontribusi

Sistem ini dikembangkan sesuai dengan spesifikasi notulensi diskusi untuk kebutuhan survei kepuasan layanan fakultas.

## Struktur Folder Utama

```
si-kepuasan-layanan/
├── app/
│   ├── Http/Controllers/
│   │   ├── Admin/           # Controller admin
│   │   └── SurveyController.php
│   └── Models/              # Eloquent models
├── database/
│   ├── migrations/          # Database schema
│   └── seeders/            # Sample data
├── resources/views/
│   ├── admin/              # Admin views
│   ├── survey/             # Public survey views
│   └── layouts/            # Layout templates
└── routes/web.php          # Application routes
```

---

**Catatan**: Aplikasi sudah siap untuk production dengan penyesuaian konfigurasi database dan environment sesuai server deployment.