# Troubleshooting Guide

## ✅ Masalah yang Sudah Diperbaiki

### 1. **Login Page Redirect Issue**

**Masalah**: Tidak bisa mengakses halaman login, selalu redirect ke halaman lain

**Penyebab**: 
- Route dashboard default Laravel masih mereferensi route yang tidak ada
- Middleware redirect tidak dikonfigurasi dengan benar
- Cache routing lama

**Solusi yang Diterapkan**:

1. **Fix AuthenticatedSessionController**:
   ```php
   // Ubah dari:
   return redirect()->intended(route('dashboard', absolute: false));
   
   // Menjadi:
   return redirect()->intended(route('admin.dashboard', absolute: false));
   ```

2. **Konfigurasi Middleware di bootstrap/app.php**:
   ```php
   ->withMiddleware(function (Middleware $middleware): void {
       $middleware->redirectGuestsTo('/login');
       $middleware->redirectUsersTo('/admin');
   })
   ```

3. **Hapus View Dashboard Default**:
   - Dihapus `resources/views/dashboard.blade.php` yang tidak terpakai

4. **Clear Cache**:
   ```bash
   php artisan optimize:clear
   php artisan key:generate
   php artisan config:clear
   php artisan route:clear
   ```

**Status**: ✅ **RESOLVED**

---

### 2. **Route [dashboard] not defined Error**

**Masalah**: Internal Server Error saat akses `/admin` - "Route [dashboard] not defined"

**Penyebab**: 
- File navigation.blade.php masih menggunakan `route('dashboard')`
- Auth controllers masih mereferensi route dashboard lama
- View cache masih menyimpan referensi lama

**Solusi yang Diterapkan**:

1. **Fix Navigation Layout**:
   ```php
   // Di resources/views/layouts/navigation.blade.php
   // Ubah semua route('dashboard') menjadi route('admin.dashboard')
   ```

2. **Fix Auth Controllers**:
   - `RegisteredUserController.php`
   - `VerifyEmailController.php` 
   - `EmailVerificationPromptController.php`
   - `EmailVerificationNotificationController.php`
   - `ConfirmablePasswordController.php`

3. **Clear View Cache**:
   ```bash
   php artisan view:clear
   php artisan optimize:clear
   ```

**Status**: ✅ **RESOLVED**

---

## 🔧 Perintah Debugging

### Cek Status Authentication
```bash
# Akses http://localhost:8000/debug-auth
# Untuk melihat status login dan routing
```

### Clear All Cache
```bash
php artisan optimize:clear
```

### Regenerate Application Key
```bash
php artisan key:generate
```

### Check Routes
```bash
php artisan route:list --name=login
php artisan route:list --name=admin
```

---

## 🚀 Cara Menjalankan Aplikasi Setelah Fix

1. **Start Server**:
   ```bash
   cd si-kepuasan-layanan
   php artisan serve
   ```

2. **Akses Login Admin**:
   - URL: `http://localhost:8000/login`
   - Email: `admin@faculty.ac.id`
   - Password: `admin123`

3. **Test Flow**:
   - Halaman publik: `http://localhost:8000`
   - Login admin: `http://localhost:8000/login`
   - Dashboard admin: `http://localhost:8000/admin`

---

## 📝 URLs Penting

| Halaman | URL | Akses |
|---------|-----|-------|
| **Halaman Publik** | `http://localhost:8000/` | Semua orang |
| **Login Admin** | `http://localhost:8000/login` | Guest only |
| **Dashboard Admin** | `http://localhost:8000/admin` | Admin only |
| **Kelola Kuesioner** | `http://localhost:8000/admin/questionnaires` | Admin only |
| **Laporan** | `http://localhost:8000/admin/reports` | Admin only |
| **Debug Auth** | `http://localhost:8000/debug-auth` | Development only |

---

## ⚠️ Catatan Penting

### Untuk Development
- Route `/debug-auth` hanya untuk development, hapus di production
- Pastikan file `.env` sudah dikonfigurasi dengan benar
- Jangan lupa jalankan `php artisan key:generate` setelah setup

### Untuk Production
1. Set `APP_ENV=production` di `.env`
2. Jalankan `php artisan config:cache`
3. Jalankan `php artisan route:cache`
4. Hapus route debug dari `web.php`

---

## 🔒 Security Checklist

- ✅ CSRF protection aktif
- ✅ Authentication middleware configured
- ✅ Guest middleware untuk login page
- ✅ Session regeneration on login
- ✅ Secure password hashing
- ✅ Input validation di semua form

---

**Sistem sekarang sudah berfungsi dengan normal!** 🎉
