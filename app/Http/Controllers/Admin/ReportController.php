<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Questionnaire;
use App\Models\Question;
use App\Models\Respondent;
use App\Models\Response;
use App\Services\GeminiAnalysisService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Rap2hpoutre\FastExcel\FastExcel;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportController extends Controller
{
    public function index()
    {
        $questionnaires = Questionnaire::withCount(['respondents', 'questions'])
            ->with('creator')
            ->latest()
            ->get();

        return view('admin.reports.index', compact('questionnaires'));
    }

    public function show(Questionnaire $questionnaire)
    {
        $questionnaire->load(['questions', 'respondents', 'creator']);

        // Statistik umum
        $stats = [
            'total_respondents' => $questionnaire->respondents->count(),
            'total_questions' => $questionnaire->questions->count(),
            'completion_rate' => $this->calculateCompletionRate($questionnaire),
        ];

        // Distribusi responden berdasarkan tipe
        $respondentDistribution = $questionnaire->respondents()
            ->select('respondent_type', DB::raw('COUNT(*) as count'))
            ->groupBy('respondent_type')
            ->pluck('count', 'respondent_type')
            ->toArray();

        // Data untuk setiap pertanyaan (statistik dasar tanpa AI per-pertanyaan)
        $questionAnalytics = [];
        foreach ($questionnaire->questions as $question) {
            $analytics = $this->analyzeQuestion($question);
            $questionAnalytics[] = $analytics;
        }

        // AI Analysis untuk SELURUH kuesioner (hanya saat tombol ditekan)
        $aiAnalysis = null;
        $enableAI = request()->has('with_ai'); // Hanya aktif saat parameter with_ai=1
        
        if ($enableAI && $questionnaire->respondents->count() >= 3) {
            try {
                $geminiService = new GeminiAnalysisService();
                $currentLanguage = 'id'; // Force Indonesian language
                
                // Clear cache if refresh is requested
                if (request()->has('refresh_ai')) {
                    try {
                        // Use database method for more reliable cache clearing
                        $clearedCount = $geminiService->clearAICacheByDatabase($questionnaire->id);
                        Log::info('AI Cache cleared', [
                            'questionnaire_id' => $questionnaire->id,
                            'method' => 'database',
                            'cleared_keys' => $clearedCount
                        ]);
                    } catch (\Exception $e) {
                        Log::warning('Failed to clear AI cache: ' . $e->getMessage());
                        // Continue with analysis even if cache clear fails
                    }
                }
                
                // Collect all responses from all questions
                $allResponses = collect();
                foreach ($questionnaire->questions as $question) {
                    $allResponses = $allResponses->merge($question->responses);
                }
                
                Log::info('AI Analysis Debug', [
                    'questionnaire_id' => $questionnaire->id,
                    'respondents_count' => $questionnaire->respondents->count(),
                    'total_responses' => $allResponses->count(),
                    'api_available' => $geminiService->isAvailable(),
                    'language' => $currentLanguage
                ]);
                
                if ($allResponses->count() >= 3) {
                    $aiAnalysis = $geminiService->analyzeQuestionnaire(
                        $questionnaire,
                        $allResponses,
                        $currentLanguage
                    );
                    
                    Log::info('AI Analysis Result', [
                        'is_real_ai' => $aiAnalysis['ai_analysis'] ?? false,
                        'sentiment' => $aiAnalysis['overall_sentiment'] ?? 'unknown'
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('AI Questionnaire Analysis failed: ' . $e->getMessage());
                $aiAnalysis = null;
            }
        }

        // Analisis per kategori
        $categoryAnalytics = $this->analyzeCategoryRatings($questionnaire);

        // Trend respons harian (7 hari terakhir)
        $responseTrend = $this->getResponseTrend($questionnaire);

        return view('admin.reports.show', compact(
            'questionnaire',
            'stats',
            'respondentDistribution',
            'questionAnalytics',
            'categoryAnalytics',
            'responseTrend',
            'aiAnalysis'
        ));
    }

    public function exportExcel(Questionnaire $questionnaire)
    {
        $questionnaire->load(['questions', 'respondents.responses.question']);
        
        // Data untuk sheet pertama - Summary
        $summaryData = [
            [
                'Questionnaire' => $questionnaire->title,
                'Description' => $questionnaire->description,
                'Target' => ucfirst($questionnaire->target_respondent),
                'Total Respondents' => $questionnaire->respondents->count(),
                'Total Questions' => $questionnaire->questions->count(),
                'Created Date' => $questionnaire->created_at->format('Y-m-d H:i:s'),
                'Created By' => $questionnaire->creator->name,
            ]
        ];
        
        // Data untuk sheet kedua - Responses
        $responsesData = [];
        foreach ($questionnaire->respondents as $respondent) {
            $row = [
                'Respondent ID' => $respondent->id,
                'Name' => $respondent->name,
                'NPM' => $respondent->npm ?? '-',
                'Email' => $respondent->email ?? '-',
                'Type' => $respondent->respondent_type,
                'Faculty' => $respondent->faculty ?? '-',
                'Department' => $respondent->department ?? '-',
                'Submitted At' => $respondent->submitted_at ? $respondent->submitted_at->format('Y-m-d H:i:s') : '-',
            ];
            
            // Tambahkan jawaban untuk setiap pertanyaan
            foreach ($questionnaire->questions as $question) {
                $response = $respondent->responses->where('question_id', $question->id)->first();
                $answer = $response ? $response->answer : '-';
                
                if ($response && $response->likert_value) {
                    $answer = $response->likert_value . ' (' . $this->getLikertLabel($response->likert_value) . ')';
                }
                
                $row['Q' . $question->order . ': ' . substr($question->question_text, 0, 50)] = $answer;
            }
            
            $responsesData[] = $row;
        }
        
        // Data untuk sheet ketiga - Question Analysis
        $questionsData = [];
        foreach ($questionnaire->questions as $question) {
            $analytics = $this->analyzeQuestion($question);
            
            $questionsData[] = [
                'Question ID' => $question->id,
                'Order' => $question->order,
                'Text' => $question->question_text,
                'Type' => $question->question_type,
                'Category' => $question->category ?? '-',
                'Is Required' => $question->is_required ? 'Yes' : 'No',
                'Total Responses' => $analytics['total_responses'],
                'Response Rate %' => $analytics['response_rate'],
                'Average Score' => isset($analytics['average_score']) ? $analytics['average_score'] : '-',
                'Satisfaction Level' => isset($analytics['satisfaction_level']) ? $analytics['satisfaction_level']['label'] : '-',
            ];
        }
        
        $filename = 'report_' . str_replace(' ', '_', $questionnaire->title) . '_' . now()->format('Y_m_d_H_i_s') . '.xlsx';
        
        return (new FastExcel([
            'Summary' => $summaryData,
            'Responses' => $responsesData,
            'Question Analysis' => $questionsData
        ]))->download($filename);
    }

    public function exportPdf(Questionnaire $questionnaire)
    {
        $questionnaire->load(['questions', 'respondents', 'creator']);

        // Statistik umum
        $stats = [
            'total_respondents' => $questionnaire->respondents->count(),
            'total_questions' => $questionnaire->questions->count(),
            'completion_rate' => $this->calculateCompletionRate($questionnaire),
        ];

        // Distribusi responden berdasarkan tipe
        $respondentDistribution = $questionnaire->respondents()
            ->select('respondent_type', DB::raw('COUNT(*) as count'))
            ->groupBy('respondent_type')
            ->pluck('count', 'respondent_type')
            ->toArray();

        // Data untuk setiap pertanyaan
        $questionAnalytics = [];
        foreach ($questionnaire->questions as $question) {
            $analytics = $this->analyzeQuestion($question);
            $questionAnalytics[] = $analytics;
        }

        // Analisis per kategori
        $categoryAnalytics = $this->analyzeCategoryRatings($questionnaire);

        $data = [
            'questionnaire' => $questionnaire,
            'stats' => $stats,
            'respondentDistribution' => $respondentDistribution,
            'questionAnalytics' => $questionAnalytics,
            'categoryAnalytics' => $categoryAnalytics,
            'generatedAt' => now()->format('d M Y H:i:s')
        ];

        $pdf = Pdf::loadView('admin.reports.pdf', $data);
        $pdf->setPaper('A4', 'portrait');
        
        $filename = 'report_' . str_replace(' ', '_', $questionnaire->title) . '_' . now()->format('Y_m_d_H_i_s') . '.pdf';
        
        return $pdf->download($filename);
    }

    private function calculateCompletionRate(Questionnaire $questionnaire)
    {
        $totalRespondents = $questionnaire->respondents->count();
        if ($totalRespondents === 0) return 0;

        $totalQuestions = $questionnaire->questions->count();
        if ($totalQuestions === 0) return 0;

        $completedResponses = Response::whereIn('respondent_id', $questionnaire->respondents->pluck('id'))
            ->count();

        $expectedResponses = $totalRespondents * $totalQuestions;
        
        return $expectedResponses > 0 ? round(($completedResponses / $expectedResponses) * 100, 2) : 0;
    }

    private function analyzeQuestion(Question $question)
    {
        $responses = $question->responses;
        
        $analytics = [
            'question' => $question,
            'total_responses' => $responses->count(),
            'response_rate' => 0,
        ];

        if ($question->question_type === 'likert') {
            // Analisis untuk skala Likert
            $distribution = [];
            $totalScore = 0;
            $responseCount = 0;

            for ($i = 1; $i <= 5; $i++) {
                $count = $responses->where('likert_value', $i)->count();
                $distribution[$i] = [
                    'count' => $count,
                    'percentage' => $responses->count() > 0 ? round(($count / $responses->count()) * 100, 1) : 0
                ];
                $totalScore += $i * $count;
                $responseCount += $count;
            }

            $analytics['distribution'] = $distribution;
            $analytics['average_score'] = $responseCount > 0 ? round($totalScore / $responseCount, 2) : 0;
            $analytics['satisfaction_level'] = $this->getSatisfactionLevel($analytics['average_score']);

        } elseif ($question->question_type === 'text') {
            // Analisis untuk pertanyaan teks
            $textResponses = $responses->pluck('answer')->filter();
            $analytics['text_responses'] = $textResponses->take(10);
            
            // Analisis AI menggunakan Gemini jika tersedia dan ada cukup data
            if ($textResponses->count() >= 3) {
                $geminiService = new GeminiAnalysisService();
                $currentLanguage = App::getLocale();
                
                $analytics['ai_analysis'] = $geminiService->analyzeFeedback(
                    $textResponses->toArray(),
                    $question->question_text,
                    $currentLanguage
                );
            } else {
                $analytics['ai_analysis'] = null;
            }
            
        } elseif ($question->question_type === 'multiple_choice') {
            // Analisis untuk pilihan ganda
            $choiceDistribution = $responses->groupBy('answer')
                ->map(function ($group) use ($responses) {
                    return [
                        'count' => $group->count(),
                        'percentage' => $responses->count() > 0 ? round(($group->count() / $responses->count()) * 100, 1) : 0
                    ];
                });
            $analytics['choice_distribution'] = $choiceDistribution;
            
        } elseif ($question->question_type === 'rating') {
            // Analisis untuk rating
            $scale = $question->scale ?? 5;
            $distribution = [];
            $totalScore = 0;
            $responseCount = 0;

            for ($i = 1; $i <= $scale; $i++) {
                $count = $responses->where('answer', $i)->count();
                $distribution[$i] = [
                    'count' => $count,
                    'percentage' => $responses->count() > 0 ? round(($count / $responses->count()) * 100, 1) : 0
                ];
                $totalScore += $i * $count;
                $responseCount += $count;
            }

            $analytics['distribution'] = $distribution;
            $analytics['average_score'] = $responseCount > 0 ? round($totalScore / $responseCount, 2) : 0;
            $analytics['scale'] = $scale;
        }

        // AI Analysis sekarang dilakukan di level questionnaire, bukan per-pertanyaan
        // Ini memberikan analisis yang lebih holistik dan menghindari timeout
        $analytics['ai_analysis'] = null;

        // Hitung response rate
        $totalPossibleResponses = $question->questionnaire->respondents->count();
        $analytics['response_rate'] = $totalPossibleResponses > 0 ? 
            round(($responses->count() / $totalPossibleResponses) * 100, 1) : 0;

        return $analytics;
    }

    private function analyzeCategoryRatings(Questionnaire $questionnaire)
    {
        $categories = $questionnaire->questions()
            ->whereNotNull('category')
            ->distinct('category')
            ->pluck('category');

        $categoryAnalytics = [];

        foreach ($categories as $category) {
            $categoryQuestions = $questionnaire->questions()
                ->where('category', $category)
                ->where('question_type', 'likert')
                ->get();

            if ($categoryQuestions->count() > 0) {
                $totalScore = 0;
                $totalResponses = 0;

                foreach ($categoryQuestions as $question) {
                    $responses = $question->responses()->whereNotNull('likert_value')->get();
                    $totalScore += $responses->sum('likert_value');
                    $totalResponses += $responses->count();
                }

                $averageScore = $totalResponses > 0 ? round($totalScore / $totalResponses, 2) : 0;

                $categoryAnalytics[] = [
                    'category' => $category,
                    'average_score' => $averageScore,
                    'satisfaction_level' => $this->getSatisfactionLevel($averageScore),
                    'question_count' => $categoryQuestions->count(),
                    'response_count' => $totalResponses
                ];
            }
        }

        // Urutkan berdasarkan average score descending
        usort($categoryAnalytics, function($a, $b) {
            return $b['average_score'] <=> $a['average_score'];
        });

        return $categoryAnalytics;
    }

    private function getResponseTrend(Questionnaire $questionnaire)
    {
        $trend = [];
        
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $count = $questionnaire->respondents()
                ->whereDate('submitted_at', $date->format('Y-m-d'))
                ->count();
            
            $trend[] = [
                'date' => $date->format('Y-m-d'),
                'date_formatted' => $date->format('d M'),
                'count' => $count
            ];
        }

        return $trend;
    }

    private function getSatisfactionLevel($score)
    {
        if ($score >= 4.5) return ['label' => 'Sangat Puas', 'color' => 'success'];
        if ($score >= 3.5) return ['label' => 'Puas', 'color' => 'info'];
        if ($score >= 2.5) return ['label' => 'Netral', 'color' => 'warning'];
        if ($score >= 1.5) return ['label' => 'Tidak Puas', 'color' => 'danger'];
        return ['label' => 'Sangat Tidak Puas', 'color' => 'dark'];
    }

    private function getLikertLabel($value)
    {
        $labels = [
            1 => 'Sangat Tidak Setuju',
            2 => 'Tidak Setuju', 
            3 => 'Netral',
            4 => 'Setuju',
            5 => 'Sangat Setuju'
        ];
        
        return $labels[$value] ?? 'Unknown';
    }
}
