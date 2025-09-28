<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Questionnaire;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Rap2hpoutre\FastExcel\FastExcel;

class BulkImportController extends Controller
{
    public function showImportForm()
    {
        return view('admin.bulk-import.index');
    }

    public function downloadTemplate()
    {
        $template = [
            [
                'question_text' => 'Bagaimana tingkat kepuasan Anda terhadap layanan akademik?',
                'question_type' => 'likert',
                'category' => 'Layanan Akademik',
                'is_required' => 'yes',
                'order' => 1,
                'options' => ''
            ],
            [
                'question_text' => 'Berikan saran untuk perbaikan layanan',
                'question_type' => 'text',
                'category' => 'Saran',
                'is_required' => 'no',
                'order' => 2,
                'options' => ''
            ],
            [
                'question_text' => 'Pilih metode komunikasi yang Anda prefer',
                'question_type' => 'multiple_choice',
                'category' => 'Komunikasi',
                'is_required' => 'yes',
                'order' => 3,
                'options' => 'Email|WhatsApp|Telepon|SMS'
            ]
        ];

        return (new FastExcel($template))->download('template_import_questions.xlsx');
    }

    public function import(Request $request)
    {
        $request->validate([
            'questionnaire_id' => 'required|exists:questionnaires,id',
            'file' => 'required|file|mimes:xlsx,xls,csv|max:2048',
            'clear_existing' => 'boolean'
        ]);

        $questionnaire = Questionnaire::findOrFail($request->questionnaire_id);
        
        try {
            $file = $request->file('file');
            $questions = (new FastExcel)->import($file);
            
            // Validasi struktur data
            $requiredColumns = ['question_text', 'question_type', 'order'];
            $errors = [];
            
            foreach ($questions as $index => $row) {
                $rowNumber = $index + 2; // +2 karena index mulai 0 dan row 1 adalah header
                
                foreach ($requiredColumns as $column) {
                    if (empty($row[$column])) {
                        $errors[] = "Row $rowNumber: $column is required";
                    }
                }
                
                // Validasi question_type
                if (!empty($row['question_type']) && !in_array($row['question_type'], ['likert', 'text', 'multiple_choice'])) {
                    $errors[] = "Row $rowNumber: Invalid question_type. Must be: likert, text, or multiple_choice";
                }
                
                // Validasi order (harus number)
                if (!empty($row['order']) && !is_numeric($row['order'])) {
                    $errors[] = "Row $rowNumber: order must be a number";
                }
                
                // Validasi is_required
                if (!empty($row['is_required']) && !in_array(strtolower($row['is_required']), ['yes', 'no', 'true', 'false', '1', '0'])) {
                    $errors[] = "Row $rowNumber: is_required must be yes/no, true/false, or 1/0";
                }
            }
            
            if (!empty($errors)) {
                return redirect()->back()->withErrors([
                    'import' => 'Import failed with validation errors:',
                    'details' => $errors
                ])->withInput();
            }

            DB::beginTransaction();
            
            // Hapus pertanyaan existing jika diminta
            if ($request->clear_existing) {
                $questionnaire->questions()->delete();
            }
            
            // Import pertanyaan baru
            $importedCount = 0;
            foreach ($questions as $row) {
                // Parse options untuk multiple choice
                $options = null;
                if ($row['question_type'] === 'multiple_choice' && !empty($row['options'])) {
                    $options = explode('|', $row['options']);
                }
                
                // Parse is_required
                $isRequired = true;
                if (!empty($row['is_required'])) {
                    $isRequired = in_array(strtolower($row['is_required']), ['yes', 'true', '1']);
                }
                
                Question::create([
                    'questionnaire_id' => $questionnaire->id,
                    'question_text' => $row['question_text'],
                    'question_type' => $row['question_type'],
                    'category' => $row['category'] ?? null,
                    'is_required' => $isRequired,
                    'order' => (int) $row['order'],
                    'options' => $options
                ]);
                
                $importedCount++;
            }
            
            DB::commit();
            
            return redirect()->back()->with('success', "Successfully imported $importedCount questions to questionnaire: {$questionnaire->title}");
            
        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->withErrors([
                'import' => 'Import failed: ' . $e->getMessage()
            ])->withInput();
        }
    }

    public function exportQuestionsTemplate(Questionnaire $questionnaire)
    {
        $questions = $questionnaire->questions()->orderBy('order')->get();
        
        $exportData = $questions->map(function ($question) {
            return [
                'question_text' => $question->question_text,
                'question_type' => $question->question_type,
                'category' => $question->category,
                'is_required' => $question->is_required ? 'yes' : 'no',
                'order' => $question->order,
                'options' => $question->options ? implode('|', $question->options) : ''
            ];
        });

        $filename = 'questions_' . str_replace(' ', '_', $questionnaire->title) . '_' . now()->format('Y_m_d') . '.xlsx';
        
        return (new FastExcel($exportData))->download($filename);
    }
}
