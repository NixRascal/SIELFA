<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SampleQuestionnaireSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = \App\Models\User::where('email', 'admin@faculty.ac.id')->first();
        
        // Kuesioner 1: Kepuasan Layanan Akademik
        $questionnaire1 = \App\Models\Questionnaire::create([
            'title' => 'Survei Kepuasan Layanan Akademik',
            'description' => 'Berikan penilaian Anda terhadap layanan akademik yang diterima di fakultas.',
            'icon' => 'fas fa-graduation-cap',
            'target_respondent' => 'mahasiswa',
            'is_active' => true,
            'start_date' => now(),
            'end_date' => now()->addMonths(1),
            'created_by' => $admin->id,
        ]);

        $academicQuestions = [
            ['text' => 'Layanan bimbingan akademik dosen sangat membantu', 'category' => 'Bimbingan Akademik'],
            ['text' => 'Dosen mudah ditemui untuk konsultasi akademik', 'category' => 'Bimbingan Akademik'],
            ['text' => 'Proses pendaftaran mata kuliah mudah dan jelas', 'category' => 'Administrasi Akademik'],
            ['text' => 'Informasi akademik disampaikan dengan jelas dan tepat waktu', 'category' => 'Administrasi Akademik'],
            ['text' => 'Fasilitas ruang kuliah nyaman dan mendukung pembelajaran', 'category' => 'Fasilitas'],
            ['text' => 'Perpustakaan menyediakan buku dan referensi yang memadai', 'category' => 'Fasilitas'],
        ];

        foreach ($academicQuestions as $index => $question) {
            \App\Models\Question::create([
                'questionnaire_id' => $questionnaire1->id,
                'question_text' => $question['text'],
                'question_type' => 'likert',
                'category' => $question['category'],
                'order' => $index + 1,
                'is_required' => true,
            ]);
        }

        // Kuesioner 2: Kepuasan Layanan Laboratorium
        $questionnaire2 = \App\Models\Questionnaire::create([
            'title' => 'Survei Kepuasan Layanan Laboratorium',
            'description' => 'Evaluasi terhadap fasilitas dan layanan laboratorium fakultas.',
            'icon' => 'fas fa-flask',
            'target_respondent' => 'mahasiswa',
            'is_active' => true,
            'start_date' => now(),
            'end_date' => now()->addMonths(1),
            'created_by' => $admin->id,
        ]);

        $labQuestions = [
            ['text' => 'Peralatan laboratorium dalam kondisi baik dan berfungsi dengan sempurna', 'category' => 'Fasilitas Lab'],
            ['text' => 'Asisten laboratorium memberikan bimbingan yang memadai', 'category' => 'Layanan Lab'],
            ['text' => 'Jadwal praktikum sesuai dengan kebutuhan mahasiswa', 'category' => 'Administrasi Lab'],
            ['text' => 'Keamanan dan kebersihan laboratorium terjaga dengan baik', 'category' => 'Fasilitas Lab'],
        ];

        foreach ($labQuestions as $index => $question) {
            \App\Models\Question::create([
                'questionnaire_id' => $questionnaire2->id,
                'question_text' => $question['text'],
                'question_type' => 'likert',
                'category' => $question['category'],
                'order' => $index + 1,
                'is_required' => true,
            ]);
        }

        // Kuesioner 3: Evaluasi Kinerja Dosen
        $questionnaire3 = \App\Models\Questionnaire::create([
            'title' => 'Evaluasi Kinerja Dosen',
            'description' => 'Penilaian terhadap kinerja dosen dalam proses pembelajaran.',
            'icon' => 'fas fa-chalkboard-teacher',
            'target_respondent' => 'mahasiswa',
            'is_active' => true,
            'start_date' => now(),
            'end_date' => now()->addMonths(1),
            'created_by' => $admin->id,
        ]);

        $dosenQuestions = [
            ['text' => 'Dosen menguasai materi perkuliahan dengan baik', 'category' => 'Kompetensi Akademik'],
            ['text' => 'Metode pengajaran dosen mudah dipahami', 'category' => 'Metode Pengajaran'],
            ['text' => 'Dosen memberikan feedback yang konstruktif', 'category' => 'Komunikasi'],
            ['text' => 'Dosen hadir tepat waktu dalam perkuliahan', 'category' => 'Kedisiplinan'],
            ['text' => 'Dosen responsif terhadap pertanyaan mahasiswa', 'category' => 'Komunikasi'],
        ];

        foreach ($dosenQuestions as $index => $question) {
            \App\Models\Question::create([
                'questionnaire_id' => $questionnaire3->id,
                'question_text' => $question['text'],
                'question_type' => 'likert',
                'category' => $question['category'],
                'order' => $index + 1,
                'is_required' => true,
            ]);
        }
    }
}
