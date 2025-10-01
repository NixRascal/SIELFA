<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Questionnaire;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Rap2hpoutre\FastExcel\FastExcel;

class QuestionnaireController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Questionnaire::with(['creator', 'respondents'])
            ->withCount('respondents');

        // Filter berdasarkan pencarian
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                  ->orWhere('description', 'like', '%' . $search . '%');
            });
        }

        // Filter berdasarkan status
        if ($request->filled('status')) {
            $status = $request->get('status');
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        // Filter berdasarkan target responden
        if ($request->filled('target')) {
            $query->where('target_respondent', $request->get('target'));
        }

        $questionnaires = $query->latest()->paginate(10);

        return view('admin.questionnaires.index', compact('questionnaires'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $targetRespondents = [
            'mahasiswa' => 'Mahasiswa',
            'dosen' => 'Dosen',
            'staf' => 'Staf',
            'alumni' => 'Alumni',
            'stakeholder' => 'Stakeholder'
        ];

        return view('admin.questionnaires.create', compact('targetRespondents'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:255',
            'target_respondent' => 'required|in:mahasiswa,dosen,staf,alumni,stakeholder',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'questions' => 'required|array|min:1',
            'questions.*.question_text' => 'required|string',
            'questions.*.question_type' => 'required|in:likert,multiple_choice,text',
            'questions.*.category' => 'nullable|string|max:255',
            'questions.*.is_required' => 'boolean',
        ]);

        try {
            DB::beginTransaction();

            $questionnaire = Questionnaire::create([
                'title' => $request->title,
                'description' => $request->description,
                'icon' => $request->icon,
                'target_respondent' => $request->target_respondent,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'created_by' => Auth::id(),
            ]);

            foreach ($request->questions as $index => $questionData) {
                Question::create([
                    'questionnaire_id' => $questionnaire->id,
                    'question_text' => $questionData['question_text'],
                    'question_type' => $questionData['question_type'],
                    'category' => $questionData['category'] ?? null,
                    'is_required' => $questionData['is_required'] ?? true,
                    'order' => $index + 1,
                ]);
            }

            DB::commit();

            return redirect()->route('admin.questionnaires.index')
                ->with('success', 'Kuesioner berhasil dibuat.');

        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan saat menyimpan kuesioner.')
                ->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Questionnaire $questionnaire)
    {
        $questionnaire->load(['questions', 'creator', 'respondents']);
        
        return view('admin.questionnaires.show', compact('questionnaire'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Questionnaire $questionnaire)
    {
        $questionnaire->load('questions');
        
        $targetRespondents = [
            'mahasiswa' => 'Mahasiswa',
            'dosen' => 'Dosen',
            'staf' => 'Staf',
            'alumni' => 'Alumni',
            'stakeholder' => 'Stakeholder'
        ];

        return view('admin.questionnaires.edit', compact('questionnaire', 'targetRespondents'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Questionnaire $questionnaire)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:255',
            'target_respondent' => 'required|in:mahasiswa,dosen,staf,alumni,stakeholder',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'questions' => 'required|array|min:1',
            'questions.*.question_text' => 'required|string',
            'questions.*.question_type' => 'required|in:likert,multiple_choice,text',
            'questions.*.category' => 'nullable|string|max:255',
            'questions.*.is_required' => 'boolean',
        ]);

        try {
            DB::beginTransaction();

            $questionnaire->update([
                'title' => $request->title,
                'description' => $request->description,
                'icon' => $request->icon,
                'target_respondent' => $request->target_respondent,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
            ]);

            // Hapus pertanyaan lama dan buat yang baru
            $questionnaire->questions()->delete();

            foreach ($request->questions as $index => $questionData) {
                Question::create([
                    'questionnaire_id' => $questionnaire->id,
                    'question_text' => $questionData['question_text'],
                    'question_type' => $questionData['question_type'],
                    'category' => $questionData['category'] ?? null,
                    'is_required' => $questionData['is_required'] ?? true,
                    'order' => $index + 1,
                ]);
            }

            DB::commit();

            return redirect()->route('admin.questionnaires.index')
                ->with('success', 'Kuesioner berhasil diperbarui.');

        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan saat memperbarui kuesioner.')
                ->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Questionnaire $questionnaire)
    {
        try {
            $questionnaire->delete();
            
            return redirect()->route('admin.questionnaires.index')
                ->with('success', 'Kuesioner berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Tidak dapat menghapus kuesioner yang sudah memiliki responden.');
        }
    }

    /**
     * Toggle questionnaire status (active/inactive)
     */
    public function toggleStatus(Questionnaire $questionnaire)
    {
        $questionnaire->update([
            'is_active' => !$questionnaire->is_active
        ]);

        $status = $questionnaire->is_active ? 'diaktifkan' : 'dinonaktifkan';
        
        return redirect()->back()
            ->with('success', "Kuesioner berhasil {$status}.");
    }

    /**
     * Export pertanyaan kuesioner ke Excel
     */
    public function exportQuestions(Questionnaire $questionnaire)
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
