<?php

namespace App\Http\Controllers;

use App\Models\Questionnaire;
use App\Models\Respondent;
use App\Models\Response;
use App\Models\User;
use App\Notifications\NewResponseNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SurveyController extends Controller
{
    public function index()
    {
        $questionnaires = Questionnaire::active()
            ->with('creator')
            ->latest()
            ->get();

        return view('survey.index', compact('questionnaires'));
    }

    public function show(Questionnaire $questionnaire)
    {
        if (!$questionnaire->is_active) {
            abort(404, 'Survei tidak tersedia.');
        }

        $questionnaire->load(['questions' => function($query) {
            $query->orderBy('order');
        }]);

        return view('survey.show', compact('questionnaire'));
    }

    public function submit(Request $request, Questionnaire $questionnaire)
    {
        if (!$questionnaire->is_active) {
            return redirect()->back()->with('error', 'Survei tidak tersedia.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'npm' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'respondent_type' => 'required|in:mahasiswa,dosen,staf,alumni,stakeholder',
            'faculty' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'responses' => 'required|array',
        ]);

        // Cek apakah sudah pernah mengisi (berdasarkan NPM atau kombinasi nama+email)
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
            return redirect()->back()->with('error', 'Anda sudah pernah mengisi survei ini sebelumnya.');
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

            // Kirim notifikasi ke semua admin
            $questionnaire->load('creator');
            $admins = User::all(); // Atau bisa dibuat role-based nanti
            
            foreach ($admins as $admin) {
                $admin->notify(new NewResponseNotification($respondent, $questionnaire));
            }

            return redirect()->route('home')->with('success', 'Terima kasih! Jawaban Anda telah berhasil disimpan.');

        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menyimpan data. Silakan coba lagi.');
        }
    }
}
