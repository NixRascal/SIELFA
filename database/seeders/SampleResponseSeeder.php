<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SampleResponseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $questionnaires = \App\Models\Questionnaire::all();

        $respondentNames = [
            'Ahmad Fadli', 'Siti Nurhaliza', 'Budi Santoso', 'Dewi Sartika', 'Eko Prasetyo',
            'Fitri Handayani', 'Gilang Ramadhan', 'Hani Kusuma', 'Indra Wijaya', 'Joko Susilo',
            'Kartika Sari', 'Lukman Hakim', 'Maya Purnama', 'Nanda Pratama', 'Olga Simatupang',
            'Putra Mahendra', 'Qori Rahayu', 'Rizki Ananda', 'Sari Melati', 'Taufik Hidayat'
        ];

        $respondentTypes = ['mahasiswa', 'dosen', 'staf', 'alumni'];
        $faculties = ['Teknik', 'Ekonomi', 'Hukum', 'MIPA', 'Pertanian'];
        $departments = ['Informatika', 'Sipil', 'Manajemen', 'Akuntansi', 'Hukum Bisnis'];

        foreach ($questionnaires as $questionnaire) {
            // Generate 15-25 responden per kuesioner
            $respondentCount = rand(15, 25);
            
            for ($i = 0; $i < $respondentCount; $i++) {
                $respondentType = $respondentTypes[array_rand($respondentTypes)];
                $name = $respondentNames[array_rand($respondentNames)] . ' ' . ($i + 1);
                
                // Buat responden dengan tanggal random dalam 7 hari terakhir
                $submittedAt = now()->subDays(rand(0, 6))->subHours(rand(0, 23));
                
                $respondent = \App\Models\Respondent::create([
                    'questionnaire_id' => $questionnaire->id,
                    'name' => $name,
                    'npm' => $respondentType === 'mahasiswa' ? '1234567' . str_pad($i, 3, '0', STR_PAD_LEFT) : null,
                    'email' => strtolower(str_replace(' ', '.', $name)) . '@university.ac.id',
                    'respondent_type' => $respondentType,
                    'faculty' => $faculties[array_rand($faculties)],
                    'department' => $departments[array_rand($departments)],
                    'submitted_at' => $submittedAt,
                ]);

                // Jawab semua pertanyaan untuk responden ini
                foreach ($questionnaire->questions as $question) {
                    if ($question->question_type === 'likert') {
                        // Generate realistic Likert responses (cenderung positif)
                        $likertValue = $this->getRealisticLikertValue();
                        
                        \App\Models\Response::create([
                            'respondent_id' => $respondent->id,
                            'question_id' => $question->id,
                            'answer' => (string) $likertValue,
                            'likert_value' => $likertValue,
                        ]);
                        
                    } elseif ($question->question_type === 'text') {
                        $textResponses = [
                            'Pelayanan sudah cukup baik, namun masih bisa ditingkatkan.',
                            'Sangat puas dengan layanan yang diberikan.',
                            'Perlu perbaikan di beberapa aspek.',
                            'Secara keseluruhan sudah memuaskan.',
                            'Harapan ke depan bisa lebih baik lagi.',
                            'Terima kasih atas layanan yang diberikan.',
                            'Masih ada ruang untuk improvement.',
                            'Pelayanan ramah dan profesional.',
                        ];
                        
                        \App\Models\Response::create([
                            'respondent_id' => $respondent->id,
                            'question_id' => $question->id,
                            'answer' => $textResponses[array_rand($textResponses)],
                        ]);
                        
                    } elseif ($question->question_type === 'multiple_choice' && $question->options) {
                        $selectedOption = $question->options[array_rand($question->options)];
                        
                        \App\Models\Response::create([
                            'respondent_id' => $respondent->id,
                            'question_id' => $question->id,
                            'answer' => $selectedOption,
                        ]);
                    }
                }
            }
        }
    }

    private function getRealisticLikertValue()
    {
        // Generate realistic distribution (cenderung ke nilai positif)
        $random = rand(1, 100);
        
        if ($random <= 5) return 1;      // 5% Sangat Tidak Setuju
        if ($random <= 15) return 2;     // 10% Tidak Setuju
        if ($random <= 35) return 3;     // 20% Netral
        if ($random <= 70) return 4;     // 35% Setuju
        return 5;                        // 30% Sangat Setuju
    }
}
