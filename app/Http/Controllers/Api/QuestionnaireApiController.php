<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Questionnaire;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class QuestionnaireApiController extends Controller
{
    /**
     * Display a listing of active questionnaires for public.
     */
    public function index()
    {
        $questionnaires = Questionnaire::active()
            ->with('creator')
            ->withCount('respondents')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $questionnaires,
            'message' => 'Active questionnaires retrieved successfully'
        ]);
    }

    /**
     * Display a listing of all questionnaires for admin.
     */
    public function adminIndex(Request $request)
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

        $questionnaires = $query->latest()->paginate($request->get('per_page', 10));

        return response()->json([
            'success' => true,
            'data' => $questionnaires,
            'message' => 'Questionnaires retrieved successfully'
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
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

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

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

            $questionnaire->load(['questions', 'creator']);

            return response()->json([
                'success' => true,
                'data' => $questionnaire,
                'message' => 'Questionnaire created successfully'
            ], 201);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Failed to create questionnaire',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource for public.
     */
    public function show(Questionnaire $questionnaire)
    {
        if (!$questionnaire->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Questionnaire not available'
            ], 404);
        }

        $questionnaire->load(['questions' => function($query) {
            $query->orderBy('order');
        }]);

        return response()->json([
            'success' => true,
            'data' => $questionnaire,
            'message' => 'Questionnaire retrieved successfully'
        ]);
    }

    /**
     * Display the specified resource for admin.
     */
    public function adminShow(Questionnaire $questionnaire)
    {
        $questionnaire->load(['questions', 'creator', 'respondents']);

        return response()->json([
            'success' => true,
            'data' => $questionnaire,
            'message' => 'Questionnaire retrieved successfully'
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Questionnaire $questionnaire)
    {
        $validator = Validator::make($request->all(), [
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

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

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

            $questionnaire->load(['questions', 'creator']);

            return response()->json([
                'success' => true,
                'data' => $questionnaire,
                'message' => 'Questionnaire updated successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Failed to update questionnaire',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Questionnaire $questionnaire)
    {
        try {
            $questionnaire->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Questionnaire deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete questionnaire with existing responses',
                'error' => $e->getMessage()
            ], 409);
        }
    }

    /**
     * Toggle questionnaire status
     */
    public function toggleStatus(Questionnaire $questionnaire)
    {
        $questionnaire->update([
            'is_active' => !$questionnaire->is_active
        ]);

        return response()->json([
            'success' => true,
            'data' => $questionnaire,
            'message' => 'Questionnaire status updated successfully'
        ]);
    }
}
