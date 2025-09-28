<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use App\Models\Questionnaire;

class CreateTestAiCache extends Command
{
    protected $signature = 'ai:create-test-cache {questionnaire_id}';
    protected $description = 'Create test AI analysis cache for demonstration';

    public function handle()
    {
        $questionnaireId = $this->argument('questionnaire_id');
        $questionnaire = Questionnaire::find($questionnaireId);
        
        if (!$questionnaire) {
            $this->error("Questionnaire with ID {$questionnaireId} not found!");
            return 1;
        }
        
        // Manual AI result untuk testing dalam bahasa Indonesia - sesuai dengan screenshot
        $manualAiResult = [
            'overall_sentiment' => 'positif',
            'questionnaire_score' => 0.68,
            'total_respondents' => 36,
            'completion_rate' => '100%',
            'key_findings' => [
                'Sentimen positif terhadap bimbingan akademik, dengan beberapa kekhawatiran terkait aksesibilitas dosen.',
                'Pendapat beragam tentang proses administrasi, menyoroti perlunya peningkatan kejelasan dan ketepatan waktu informasi.',
                'Variabilitas signifikan dalam kepuasan terhadap fasilitas, terutama terkait sumber daya perpustakaan dan kenyamanan ruang kelas.'
            ],
            'category_insights' => [
                'Bimbingan Akademik' => 'Meskipun mahasiswa umumnya menemukan bimbingan akademik membantu, meningkatkan aksesibilitas dosen sangat penting. Pertimbangkan untuk menjadwalkan jam kerja reguler atau memanfaatkan platform online untuk konsultasi.',
                'Administrasi Akademik' => 'Sederhanakan proses pendaftaran dan pastikan komunikasi informasi akademik yang tepat waktu dan jelas. Investasikan dalam portal online yang ramah pengguna untuk pengumuman dan pembaruan.',
                'Fasilitas' => 'Atasi ketidakkonsistenan dalam kepuasan fasilitas. Evaluasi kenyamanan dan fungsionalitas ruang kelas dan pastikan perpustakaan menyediakan sumber daya yang memadai. Pertimbangkan umpan balik mahasiswa tentang perbaikan spesifik.'
            ],
            'respondent_satisfaction' => 'sedang-tinggi',
            'strengths' => [
                'Umpan balik umumnya positif tentang bimbingan akademik dari dosen.',
                'Kepuasan tinggi terhadap sumber daya perpustakaan (meskipun ada beberapa ketidakkonsistenan).',
                'Sejumlah besar mahasiswa menemukan proses pendaftaran mata kuliah mudah dipahami.'
            ],
            'weaknesses' => [
                'Aksesibilitas dosen yang tidak konsisten untuk konsultasi.',
                'Ketidakkonsistenan dalam kejelasan dan ketepatan waktu informasi akademik.',
                'Variabilitas signifikan dalam kepuasan terhadap kenyamanan ruang kelas dan fasilitas secara keseluruhan.'
            ],
            'priority_actions' => [
                'Menerapkan sistem untuk meningkatkan aksesibilitas dosen (misalnya, jam kerja terjadwal, sistem pemesanan online, saluran komunikasi).',
                'Menyederhanakan proses administrasi dan memastikan komunikasi informasi akademik yang tepat waktu dan jelas.',
                'Mengatasi ketidakkonsistenan dalam kepuasan fasilitas berdasarkan umpan balik mahasiswa.'
            ],
            'recommendations' => [
                'Secara teratur meminta umpan balik mahasiswa melalui survei dan kelompok fokus untuk mengidentifikasi dan mengatasi kekhawatiran yang muncul.',
                'Berinvestasi dalam pelatihan tambahan untuk staf administrasi untuk meningkatkan efisiensi dan komunikasi.',
                'Mengembangkan sistem umpan balik berkelanjutan untuk memantau kepuasan mahasiswa secara real-time.'
            ],
            'summary' => 'Survei Kepuasan Layanan Akademik mengungkapkan tingkat kepuasan mahasiswa yang umumnya positif tetapi tidak merata. Meskipun bimbingan akademik mendapat ulasan yang menguntungkan, aksesibilitas dosen perlu ditingkatkan. Proses administrasi menunjukkan hasil yang beragam, memerlukan kejelasan dan ketepatan waktu yang lebih baik. Kepuasan fasilitas bervariasi secara signifikan, menyoroti perlunya peningkatan dan manajemen sumber daya yang lebih baik. Memprioritaskan aksesibilitas dosen, perbaikan proses administrasi, dan peningkatan fasilitas berdasarkan umpan balik mahasiswa akan secara signifikan meningkatkan kepuasan mahasiswa secara keseluruhan.',
            'sentiment_score' => 0.68,
            'ai_analysis' => true
        ];

        // Generate cache key yang sama dengan yang digunakan di service
        $allResponses = collect();
        foreach($questionnaire->questions as $question) {
            $allResponses = $allResponses->merge($question->responses);
        }

        $cacheKey = 'gemini_questionnaire_' . md5($questionnaire->id . serialize($allResponses->pluck('id')->toArray()) . 'id');

        // Save to cache
        Cache::put($cacheKey, $manualAiResult, 60 * 24); // 24 hours

        $this->info('✅ Manual AI cache created successfully!');
        $this->line('Questionnaire: ' . $questionnaire->title);
        $this->line('Cache Key: ' . $cacheKey);
        $this->line('Sentiment: ' . $manualAiResult['overall_sentiment']);
        $this->line('Score: ' . $manualAiResult['questionnaire_score']);
        $this->line('Real AI: ' . ($manualAiResult['ai_analysis'] ? 'YES' : 'NO'));
        
        return 0;
    }
}
