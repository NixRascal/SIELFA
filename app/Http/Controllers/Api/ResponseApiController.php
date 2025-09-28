<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Questionnaire;
use App\Models\Respondent;
use App\Models\Response;
use App\Models\User;
use App\Notifications\NewResponseNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ResponseApiController extends Controller
{
    /**
     * Display a listing of responses for a questionnaire.
     */
    public function index(Request $request, Questionnaire $questionnaire)
    {
        $query = $questionnaire->respondents()
            ->with(['responses.question'])
            ->latest('submitted_at');

        // Filter berdasarkan jenis responden
        if ($request->filled('respondent_type')) {
            $query->where('respondent_type', $request->get('respondent_type'));
        }

        // Filter berdasarkan tanggal
        if ($request->filled('date_from')) {
            $query->whereDate('submitted_at', '>=', $request->get('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('submitted_at', '<=', $request->get('date_to'));
        }

        $responses = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $responses,
            'message' => 'Responses retrieved successfully'
        ]);
    }

    /**
     * Store a newly created response.
     */
    public function store(Request $request, Questionnaire $questionnaire)
    {
        if (!$questionnaire->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Survey not available'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'npm' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'respondent_type' => 'required|in:mahasiswa,dosen,staf,alumni,stakeholder',
            'faculty' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'responses' => 'required|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        // Cek apakah sudah pernah mengisi
        $existingRespondent = Respondent::where('questionnaire_id', $questionnaire->id)
            ->where(function($query) use ($request) {
                if ($request->npm) {
                    $query->where('npm', $request->npm);
                } else {
                    $query->where('name', $request->name)
                          ->where('email', $request->email);
                }
            })
            ->first();

        if ($existingRespondent) {
            return response()->json([
                'success' => false,
                'message' => 'You have already submitted a response for this survey'
            ], 409);
        }

        try {
            DB::beginTransaction();

            // Simpan data responden
            $respondent = Respondent::create([
                'questionnaire_id' => $questionnaire->id,
                'name' => $request->name,
                'npm' => $request->npm,
                'email' => $request->email,
                'respondent_type' => $request->respondent_type,
                'faculty' => $request->faculty,
                'department' => $request->department,
                'submitted_at' => now(),
            ]);

            // Simpan jawaban
            foreach ($request->responses as $questionId => $answer) {
                $responseData = [
                    'respondent_id' => $respondent->id,
                    'question_id' => $questionId,
                    'answer' => $answer,
                ];

                // Jika jawaban berupa angka (skala likert), simpan juga di kolom likert_value
                if (is_numeric($answer) && $answer >= 1 && $answer <= 5) {
                    $responseData['likert_value'] = (int) $answer;
                }

                Response::create($responseData);
            }

            DB::commit();

            // Kirim notifikasi ke admin (async)
            $questionnaire->load('creator');
            $admins = User::all();
            
            foreach ($admins as $admin) {
                $admin->notify(new NewResponseNotification($respondent, $questionnaire));
            }

            return response()->json([
                'success' => true,
                'data' => $respondent->load('responses'),
                'message' => 'Response submitted successfully'
            ], 201);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit response',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified response.
     */
    public function show(Response $response)
    {
        $response->load(['respondent', 'question']);

        return response()->json([
            'success' => true,
            'data' => $response,
            'message' => 'Response retrieved successfully'
        ]);
    }

    /**
     * Remove the specified response.
     */
    public function destroy(Response $response)
    {
        try {
            $response->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Response deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete response',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Webhook endpoint for external integrations
     */
    public function webhook(Request $request)
    {
        // Implementasi webhook untuk integrasi dengan sistem eksternal
        $validator = Validator::make($request->all(), [
            'event' => 'required|string',
            'questionnaire_id' => 'required|exists:questionnaires,id',
            'data' => 'required|array'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid webhook payload',
                'errors' => $validator->errors()
            ], 422);
        }

        // Log webhook untuk debugging
        \Log::info('Webhook received', [
            'event' => $request->event,
            'questionnaire_id' => $request->questionnaire_id,
            'data' => $request->data,
            'timestamp' => now()
        ]);

        switch ($request->event) {
            case 'response.submitted':
                // Handle response submitted event
                return response()->json([
                    'success' => true,
                    'message' => 'Response submitted webhook processed'
                ]);
                
            case 'questionnaire.updated':
                // Handle questionnaire updated event
                return response()->json([
                    'success' => true,
                    'message' => 'Questionnaire updated webhook processed'
                ]);
                
            default:
                return response()->json([
                    'success' => false,
                    'message' => 'Unknown webhook event'
                ], 400);
        }
    }
}
