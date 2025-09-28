<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Questionnaire;
use App\Models\Respondent;
use App\Models\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_questionnaires' => Questionnaire::count(),
            'active_questionnaires' => Questionnaire::where('is_active', true)->count(),
            'total_responses' => Respondent::count(),
            'total_questions' => Response::count(),
        ];

        // Kuesioner terbaru
        $recent_questionnaires = Questionnaire::with(['creator'])
            ->latest()
            ->take(5)
            ->get();

        // Respon terbaru
        $recent_responses = Respondent::with(['questionnaire'])
            ->latest('submitted_at')
            ->take(10)
            ->get();

        // Data untuk grafik - distribusi jenis responden
        $respondent_distribution = Respondent::selectRaw('respondent_type, COUNT(*) as total')
            ->groupBy('respondent_type')
            ->pluck('total', 'respondent_type')
            ->toArray();

        return view('admin.dashboard', compact(
            'stats', 
            'recent_questionnaires', 
            'recent_responses',
            'respondent_distribution'
        ));
    }
}
