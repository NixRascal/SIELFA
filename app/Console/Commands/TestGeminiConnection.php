<?php

namespace App\Console\Commands;

use App\Services\GeminiAnalysisService;
use Illuminate\Console\Command;

class TestGeminiConnection extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gemini:test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test Google Gemini AI connection and analyze sample feedback';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🤖 Testing Google Gemini AI Connection...');
        $this->newLine();

        $geminiService = new GeminiAnalysisService();

        // Check if API key is configured
        if (!$geminiService->isAvailable()) {
            $this->error('❌ GEMINI_API_KEY not found in .env file');
            $this->warn('Please add your Gemini API key to .env:');
            $this->line('GEMINI_API_KEY=your_api_key_here');
            $this->newLine();
            $this->info('Get your API key from: https://aistudio.google.com/app/apikey');
            return 1;
        }

        $this->info('✅ API Key found in configuration');
        $this->newLine();

        // Sample feedback data for testing
        $sampleFeedback = [
            "Pelayanan sangat baik dan ramah, staff sangat membantu dalam menyelesaikan masalah saya",
            "Sistem antrian terlalu lama, perlu diperbaiki agar lebih efisien",
            "Fasilitas cukup lengkap tetapi ruang tunggu kurang nyaman",
            "Prosedur administrasi mudah dipahami dan cepat",
            "Website sering error saat akses jam sibuk, mohon diperbaiki"
        ];

        $questionText = "Berikan saran untuk perbaikan layanan fakultas";

        $this->info('📝 Testing with sample feedback data...');
        $this->line('Question: ' . $questionText);
        $this->line('Sample responses: ' . count($sampleFeedback) . ' items');
        $this->newLine();

        $startTime = microtime(true);

        try {
            $this->warn('⏳ Analyzing with Gemini AI (this may take 10-30 seconds)...');
            
            $analysis = $geminiService->analyzeFeedback($sampleFeedback, $questionText, 'id');
            
            $endTime = microtime(true);
            $duration = round($endTime - $startTime, 2);

            $this->newLine();
            $this->info("✅ Analysis completed successfully in {$duration} seconds!");
            $this->newLine();

            // Display results
            $this->displayResults($analysis);

            $this->newLine();
            $this->info('🎉 Google Gemini integration is working correctly!');
            return 0;

        } catch (\Exception $e) {
            $endTime = microtime(true);
            $duration = round($endTime - $startTime, 2);

            $this->newLine();
            $this->error("❌ Error after {$duration} seconds: " . $e->getMessage());
            $this->newLine();
            
            $this->warn('Common issues:');
            $this->line('1. Invalid API key - check your GEMINI_API_KEY');
            $this->line('2. Network connectivity issues');
            $this->line('3. API quota exceeded');
            $this->line('4. Service temporarily unavailable');
            
            return 1;
        }
    }

    private function displayResults($analysis)
    {
        $this->line('<fg=cyan>📊 ANALYSIS RESULTS:</fg=cyan>');
        $this->newLine();

        // Overall Sentiment
        $sentiment = ucfirst($analysis['overall_sentiment']);
        $score = number_format($analysis['sentiment_score'] * 100, 1);
        $color = $this->getSentimentColor($analysis['overall_sentiment']);
        
        $this->line("<fg={$color}>😊 Overall Sentiment: {$sentiment} ({$score}%)</fg={$color}>");
        $this->newLine();

        // Summary
        $this->line('<fg=yellow>📝 Summary:</fg=yellow>');
        $this->line('   ' . $analysis['summary']);
        $this->newLine();

        // Main Themes
        $this->line('<fg=blue>🏷️  Main Themes:</fg=blue>');
        foreach ($analysis['main_themes'] as $theme) {
            $this->line("   • {$theme}");
        }
        $this->newLine();

        // Key Insights
        $this->line('<fg=magenta>💡 Key Insights:</fg=magenta>');
        foreach ($analysis['key_insights'] as $insight) {
            $this->line("   • {$insight}");
        }
        $this->newLine();

        // Recommendations
        $this->line('<fg=green>📋 Recommendations:</fg=green>');
        foreach ($analysis['recommendations'] as $recommendation) {
            $this->line("   • {$recommendation}");
        }
        $this->newLine();

        // Additional info
        if (isset($analysis['positive_points'])) {
            $this->line('<fg=green>👍 Positive Points:</fg=green>');
            foreach ($analysis['positive_points'] as $point) {
                $this->line("   ✓ {$point}");
            }
            $this->newLine();
        }

        if (isset($analysis['areas_for_improvement'])) {
            $this->line('<fg=red>🔧 Areas for Improvement:</fg=red>');
            foreach ($analysis['areas_for_improvement'] as $area) {
                $this->line("   ⚠ {$area}");
            }
        }
    }

    private function getSentimentColor($sentiment)
    {
        switch (strtolower($sentiment)) {
            case 'positif':
            case 'positive':
                return 'green';
            case 'negatif':
            case 'negative':
                return 'red';
            default:
                return 'yellow';
        }
    }
}
