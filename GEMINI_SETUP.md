# 🤖 Setup Google Gemini AI Analysis

## Fitur Analisis AI

Sistem sekarang dilengkapi dengan **Google Gemini AI** untuk menganalisis feedback dan saran responden secara otomatis. Fitur ini memberikan insight mendalam tentang:

- ✅ **Analisis Sentimen** - Deteksi sentimen positif/negatif/netral
- ✅ **Tema Utama** - Identifikasi tema-tema yang sering muncul
- ✅ **Insight Kunci** - Wawasan penting dari feedback
- ✅ **Rekomendasi** - Saran perbaikan berdasarkan feedback
- ✅ **Poin Positif & Area Perbaikan** - Analisis terstruktur
- ✅ **Skor Sentimen** - Scoring numerik 0-100%

## Setup Konfigurasi

### 1. Dapatkan Google Gemini API Key

1. Kunjungi [Google AI Studio](https://aistudio.google.com/app/apikey)
2. Login dengan akun Google Anda
3. Klik **"Create API Key"**
4. Copy API Key yang dihasilkan

### 2. Tambahkan ke Environment Variables

Buka file `.env` di root project dan tambahkan:

```bash
# Google Gemini AI Configuration
GEMINI_API_KEY=your_gemini_api_key_here
GEMINI_MODEL=gemini-1.5-flash
GEMINI_TIMEOUT=30
```

**Ganti `your_gemini_api_key_here` dengan API key yang Anda dapatkan dari langkah 1.**

### 3. Clear Cache Laravel

```bash
php artisan config:clear
php artisan cache:clear
```

## Cara Kerja

### Otomatis Analisis
- Analisis AI **otomatis aktif** untuk semua pertanyaan tipe "teks"
- Minimal **3 respons** diperlukan untuk analisis yang meaningful
- Hasil analisis di-**cache selama 24 jam** untuk performa optimal

### Tampilan Analisis
- **Dashboard Admin**: Analisis tampil di bagian detail per pertanyaan
- **Export PDF**: Analisis AI included dalam laporan PDF
- **Excel Export**: Data analisis disertakan dalam sheet terpisah

### Fitur Fallback
- Jika API key tidak ada: System tetap berjalan dengan analisis basic
- Jika API error: Menampilkan pesan informatif tanpa crash
- Jika respons < 3: Skip analisis AI, tampilkan sample responses saja

## Monitoring & Troubleshooting

### Check Status
```bash
# Cek apakah API key sudah terkonfigurasi
php artisan tinker
>>> app(\App\Services\GeminiAnalysisService::class)->isAvailable()
```

### Error Logging
- Error Gemini API dicatat di `storage/logs/laravel.log`
- Monitor untuk troubleshooting

### Batas Penggunaan
- **Gratis**: 60 requests per menit
- **Rate limiting**: Otomatis handle dengan cache
- **Timeout**: 30 detik per request

## Contoh Output Analisis

```json
{
  "overall_sentiment": "positif",
  "sentiment_score": 0.75,
  "summary": "Responden umumnya puas dengan layanan yang diberikan...",
  "main_themes": [
    "Kualitas pelayanan", 
    "Kecepatan respons", 
    "Profesionalisme staff"
  ],
  "key_insights": [
    "Mayoritas responden mengapresiasi kecepatan pelayanan",
    "Perlu perbaikan pada sistem antrian",
    "Staff dinilai sangat profesional"
  ],
  "recommendations": [
    "Tingkatkan sistem antrian digital",
    "Pertahankan kualitas staff yang sudah baik",
    "Tambah training customer service"
  ],
  "positive_points": [
    "Pelayanan yang ramah",
    "Respon yang cepat"
  ],
  "areas_for_improvement": [
    "Sistem antrian",
    "Fasilitas ruang tunggu"
  ]
}
```

## FAQ

**Q: Analisis AI tidak muncul?**
A: Pastikan:
- GEMINI_API_KEY sudah dikonfigurasi di .env
- Minimal 3 respons teks tersedia
- Internet connection stabil
- Cache sudah di-clear

**Q: Apakah data aman?**
A: Ya, data dikirim ke Google Gemini secara encrypted dan tidak disimpan oleh Google untuk training model.

**Q: Biaya penggunaan?**
A: Google Gemini menyediakan free tier yang cukup untuk sebagian besar use case. Cek [pricing](https://ai.google.dev/pricing) untuk detail.

**Q: Bahasa yang didukung?**
A: Sistem mendukung analisis dalam Bahasa Indonesia dan English, menyesuaikan dengan setting bahasa aplikasi.

## Advanced Configuration

### Custom Prompts
Untuk memodifikasi prompt AI, edit file:
```
app/Services/GeminiAnalysisService.php
```

### Cache Duration
Default: 24 jam. Untuk mengubah:
```php
// Ubah di method analyzeFeedback()
Cache::put($cacheKey, $analysis, 60 * 24); // 24 jam
```

### Threshold Response
Default: 3 respons minimum. Untuk mengubah:
```php
// Di ReportController.php
if ($textResponses->count() >= 3) {
    // Ubah angka 3 sesuai kebutuhan
}
```

---

## 🎯 Status Integration

✅ **Google Gemini AI berhasil terintegrasi!**
- Setup mudah dengan API key
- Analisis otomatis untuk semua feedback teks
- UI yang menarik dengan badge sentimen
- Export PDF & Excel support
- Error handling yang robust
- Cache untuk performa optimal

**Sistem Kepuasan Layanan Fakultas sekarang powered by AI!** 🚀
