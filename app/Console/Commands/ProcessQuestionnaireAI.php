<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Questionnaire;
use App\Models\Question;
use App\Services\GeminiAnalysisService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ProcessQuestionnaireAI extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'questionnaire:process-ai {questionnaire_id?} {--force} {--all}';

    /**
     * The console command description.
     */
    protected $description = 'Process AI analysis for complete questionnaire (not per-question) in background';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $questionnaire_id = $this->argument('questionnaire_id');
        $force = $this->option('force');
        $all = $this->option('all');

        if ($all) {
            $questionnaires = Questionnaire::with(['questions', 'respondents'])->get();
            $this->info("Processing AI analysis for all questionnaires...");
        } elseif ($questionnaire_id) {
            $questionnaires = [Questionnaire::with(['questions', 'respondents'])->findOrFail($questionnaire_id)];
            $this->info("Processing AI analysis for questionnaire ID: {$questionnaire_id}");
        } else {
            $this->error("Please provide questionnaire_id or use --all option");
            return 1;
        }

        $geminiService = new GeminiAnalysisService();
        $processedCount = 0;
        $skippedCount = 0;
        $errorCount = 0;

        foreach ($questionnaires as $questionnaire) {
            $this->line("\n📋 Processing: {$questionnaire->title}");
            
            // Collect all responses for this questionnaire
            $allResponses = collect();
            foreach ($questionnaire->questions as $question) {
                $allResponses = $allResponses->merge($question->responses);
            }
            
            if ($allResponses->count() < 3) {
                $this->line("  ⏭️  Questionnaire {$questionnaire->id}: Insufficient total responses ({$allResponses->count()})");
                $skippedCount++;
                continue;
            }

            // Check if analysis already exists and not forced
            $cacheKey = $this->getQuestionnaireCacheKey($questionnaire, $allResponses);
            if (!$force && Cache::has($cacheKey)) {
                $this->line("  ✅ Questionnaire {$questionnaire->id}: Already analyzed (use --force to reprocess)");
                $skippedCount++;
                continue;
            }

            $this->line("  🤖 Questionnaire {$questionnaire->id}: Processing AI analysis...");
            
            try {
                $analysis = $geminiService->analyzeQuestionnaire(
                    $questionnaire,
                    $allResponses,
                    'id' // Default language
                );
                
                if ($analysis) {
                    Cache::put($cacheKey, $analysis, 86400); // 24 hours
                    $this->line("  ✅ Questionnaire {$questionnaire->id}: Analysis completed and cached");
                    
                    // Safe access to analysis results
                    $score = isset($analysis['questionnaire_score']) ? number_format($analysis['questionnaire_score'] * 100, 1) : 'N/A';
                    $sentiment = isset($analysis['overall_sentiment']) ? ucfirst($analysis['overall_sentiment']) : 'N/A';
                    
                    $this->line("    📊 Score: {$score}%");
                    $this->line("    😊 Sentiment: {$sentiment}");
                    $processedCount++;
                } else {
                    $this->line("  ⚠️  Questionnaire {$questionnaire->id}: Analysis returned null");
                    $skippedCount++;
                }
                
                // Small delay to avoid API rate limits
                sleep(2);
                
            } catch (\Exception $e) {
                $this->error("  ❌ Questionnaire {$questionnaire->id}: Error - " . $e->getMessage());
                Log::error("AI Analysis failed for questionnaire {$questionnaire->id}: " . $e->getMessage());
                $errorCount++;
            }
        }

        $this->line("\n📊 Processing Summary:");
        $this->line("  ✅ Processed: {$processedCount}");
        $this->line("  ⏭️  Skipped: {$skippedCount}");
        $this->line("  ❌ Errors: {$errorCount}");

        return 0;
    }


    private function getQuestionnaireCacheKey($questionnaire, $allResponses)
    {
        $responseIds = $allResponses->pluck('id')->toArray();
        $cacheData = $questionnaire->id . serialize($responseIds) . 'id'; // language
        
        return 'gemini_questionnaire_' . md5($cacheData);
    }
}