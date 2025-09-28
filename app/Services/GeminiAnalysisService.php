<?php

namespace App\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class GeminiAnalysisService
{
    protected $client;
    protected $apiKey;
    protected $baseUrl;

    public function __construct()
    {
        $this->client = new Client();
        $this->apiKey = config('services.gemini.api_key');
        $model = config('services.gemini.model', 'gemini-1.5-flash');
        $this->baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':generateContent';
    }

    /**
     * Analisis saran dan feedback teks menggunakan Google Gemini
     */
    public function analyzeFeedback(array $textResponses, string $questionText, string $language = 'id')
    {
        if (empty($textResponses) || empty($this->apiKey)) {
            return $this->getDefaultAnalysis($language);
        }

        try {
            // Cache key berdasarkan hash dari responses
            $cacheKey = 'gemini_analysis_' . md5(implode('|', $textResponses) . $questionText);
            
            // Cek cache dulu (valid 24 jam)
            if (Cache::has($cacheKey)) {
                return Cache::get($cacheKey);
            }

            $combinedText = implode("\n", $textResponses);
            $prompt = $this->buildPrompt($combinedText, $questionText, $language);
            
            $response = $this->client->post($this->baseUrl, [
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
                'query' => [
                    'key' => $this->apiKey
                ],
                'json' => [
                    'contents' => [
                        [
                            'parts' => [
                                [
                                    'text' => $prompt
                                ]
                            ]
                        ]
                    ],
                    'generationConfig' => [
                        'temperature' => 0.4,
                        'topK' => 32,
                        'topP' => 1,
                        'maxOutputTokens' => 1000,
                    ]
                ],
                'timeout' => 30
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            
            if (isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                $analysisText = $data['candidates'][0]['content']['parts'][0]['text'];
                $analysis = $this->parseAnalysisResult($analysisText, $language);
                
                // Cache result selama 24 jam
                Cache::put($cacheKey, $analysis, 60 * 24);
                
                return $analysis;
            }

            Log::warning('Gemini API: Invalid response format', ['response' => $data]);
            return $this->getDefaultAnalysis($language);

        } catch (\Exception $e) {
            Log::error('Gemini API Error: ' . $e->getMessage(), [
                'question' => $questionText,
                'responses_count' => count($textResponses)
            ]);
            
            return $this->getDefaultAnalysis($language);
        }
    }

    /**
     * Build prompt untuk analisis feedback
     */
    private function buildPrompt(string $combinedText, string $questionText, string $language)
    {
        if ($language === 'en') {
            return "As an expert data analyst, please analyze the following survey responses for the question: \"{$questionText}\"

Survey Responses:
{$combinedText}

Please provide a comprehensive analysis in JSON format with the following structure:
{
    \"overall_sentiment\": \"positive/neutral/negative\",
    \"main_themes\": [\"theme1\", \"theme2\", \"theme3\"],
    \"key_insights\": [\"insight1\", \"insight2\", \"insight3\"],
    \"recommendations\": [\"recommendation1\", \"recommendation2\", \"recommendation3\"],
    \"summary\": \"Brief summary of overall feedback\",
    \"positive_points\": [\"point1\", \"point2\"],
    \"areas_for_improvement\": [\"area1\", \"area2\"],
    \"sentiment_score\": 0.0-1.0
}

Focus on:
1. Identifying common themes and patterns
2. Extracting actionable insights
3. Providing constructive recommendations
4. Maintaining objectivity in analysis

Please respond in valid JSON format only.";
        } else {
            return "Sebagai seorang ahli analisis data, silakan analisis respons survei berikut untuk pertanyaan: \"{$questionText}\"

Respons Survei:
{$combinedText}

Berikan analisis komprehensif dalam format JSON dengan struktur berikut:
{
    \"overall_sentiment\": \"positif/netral/negatif\",
    \"main_themes\": [\"tema1\", \"tema2\", \"tema3\"],
    \"key_insights\": [\"insight1\", \"insight2\", \"insight3\"],
    \"recommendations\": [\"rekomendasi1\", \"rekomendasi2\", \"rekomendasi3\"],
    \"summary\": \"Ringkasan singkat feedback keseluruhan\",
    \"positive_points\": [\"poin1\", \"poin2\"],
    \"areas_for_improvement\": [\"area1\", \"area2\"],
    \"sentiment_score\": 0.0-1.0
}

Fokus pada:
1. Identifikasi tema dan pola umum
2. Ekstraksi insight yang actionable
3. Memberikan rekomendasi konstruktif
4. Menjaga objektivitas dalam analisis

Harap respons dalam format JSON yang valid saja.";
        }
    }

    /**
     * Parse hasil analisis dari Gemini
     */
    private function parseAnalysisResult(string $analysisText, string $language)
    {
        try {
            // Clean JSON dari markdown atau text ekstra
            $cleanJson = preg_replace('/```json\s*|\s*```/', '', $analysisText);
            $cleanJson = trim($cleanJson);
            
            $parsed = json_decode($cleanJson, true);
            
            if (json_last_error() === JSON_ERROR_NONE && is_array($parsed)) {
                // Validasi structure
                $required = ['overall_sentiment', 'main_themes', 'key_insights', 'recommendations', 'summary'];
                foreach ($required as $field) {
                    if (!isset($parsed[$field])) {
                        throw new \Exception("Missing required field: {$field}");
                    }
                }
                
                // Ensure sentiment score is float
                if (isset($parsed['sentiment_score'])) {
                    $parsed['sentiment_score'] = (float) $parsed['sentiment_score'];
                } else {
                    $parsed['sentiment_score'] = 0.5; // Default neutral
                }
                
                // Calculate actual sentiment score from Likert data if AI gave default value
                if ($parsed['sentiment_score'] == 0.5) {
                    $questionnaire = request()->route('questionnaire');
                    if ($questionnaire && $questionnaire->questions) {
                        $allResponses = collect();
                        foreach ($questionnaire->questions as $question) {
                            $allResponses = $allResponses->merge($question->responses);
                        }
                        
                        $likertResponses = $allResponses->where('likert_value', '!=', null);
                        if ($likertResponses->count() > 0) {
                            $averageScore = $likertResponses->avg('likert_value');
                            $calculatedScore = $averageScore / 5.0;
                            $parsed['sentiment_score'] = $calculatedScore;
                            
                            Log::info('Calculated sentiment score from Likert data', [
                                'likert_average' => $averageScore,
                                'calculated_score' => $calculatedScore,
                                'responses_count' => $likertResponses->count()
                            ]);
                        }
                    }
                }
                
                // Update sentiment based on calculated score
                $score = $parsed['sentiment_score'];
                if ($score >= 0.7) {
                    $parsed['overall_sentiment'] = 'positif';
                } elseif ($score <= 0.4) {
                    $parsed['overall_sentiment'] = 'negatif';
                } else {
                    $parsed['overall_sentiment'] = 'netral';
                }
                
                // Add questionnaire-specific data
                $parsed['questionnaire_score'] = $parsed['sentiment_score'];
                $parsed['ai_analysis'] = true;
                
                // Determine satisfaction level based on score
                $score = $parsed['sentiment_score'];
                if ($score >= 0.8) $parsed['respondent_satisfaction'] = 'Very High';
                elseif ($score >= 0.6) $parsed['respondent_satisfaction'] = 'High';
                elseif ($score >= 0.4) $parsed['respondent_satisfaction'] = 'Medium';
                elseif ($score >= 0.2) $parsed['respondent_satisfaction'] = 'Low';
                else $parsed['respondent_satisfaction'] = 'Very Low';
                
                // Log final parsed result
                Log::info('Final parsed AI result', [
                    'sentiment' => $parsed['overall_sentiment'],
                    'sentiment_score' => $parsed['sentiment_score'],
                    'satisfaction' => $parsed['respondent_satisfaction'],
                    'key_insights_count' => count($parsed['key_insights'] ?? []),
                    'positive_points_count' => count($parsed['positive_points'] ?? []),
                    'areas_for_improvement_count' => count($parsed['areas_for_improvement'] ?? [])
                ]);
                
                return $parsed;
            }
            
            throw new \Exception('Invalid JSON structure');
            
        } catch (\Exception $e) {
            Log::warning('Failed to parse Gemini analysis result: ' . $e->getMessage(), [
                'raw_text' => $analysisText
            ]);
            
            return $this->getDefaultAnalysis($language);
        }
    }

    /**
     * Default analysis jika Gemini tidak tersedia
     */
    private function getDefaultAnalysis(string $language)
    {
        if ($language === 'en') {
            return [
                'overall_sentiment' => 'neutral',
                'main_themes' => ['General feedback', 'Service quality', 'User experience'],
                'key_insights' => [
                    'Responses show varied perspectives',
                    'Multiple areas of feedback identified',
                    'Further analysis recommended'
                ],
                'recommendations' => [
                    'Review individual responses for detailed insights',
                    'Consider conducting follow-up surveys',
                    'Implement feedback collection improvements'
                ],
                'summary' => 'Basic analysis completed. AI-powered analysis unavailable.',
                'positive_points' => ['Feedback received', 'Engagement present'],
                'areas_for_improvement' => ['AI analysis setup', 'Detailed categorization'],
                'sentiment_score' => 0.5,
                'ai_analysis' => false
            ];
        } else {
            return [
                'overall_sentiment' => 'netral',
                'main_themes' => ['Feedback umum', 'Kualitas layanan', 'Pengalaman pengguna'],
                'key_insights' => [
                    'Respons menunjukkan perspektif yang beragam',
                    'Teridentifikasi beberapa area feedback',
                    'Disarankan analisis lebih lanjut'
                ],
                'recommendations' => [
                    'Tinjau respons individual untuk insight detail',
                    'Pertimbangkan survei lanjutan',
                    'Implementasi peningkatan pengumpulan feedback'
                ],
                'summary' => 'Analisis dasar selesai. Analisis AI tidak tersedia.',
                'positive_points' => ['Feedback diterima', 'Engagement ada'],
                'areas_for_improvement' => ['Setup analisis AI', 'Kategorisasi detail'],
                'sentiment_score' => 0.5,
                'ai_analysis' => false
            ];
        }
    }

    /**
     * Analyze Likert scale responses using Gemini AI
     */
    public function analyzeLikertResponses($responses, $questionText, $statistics, $language = 'id')
    {
        if (!$this->isAvailable() || count($responses) < 3) {
            return $this->getDefaultAnalysisForLikert($language);
        }

        try {
            $cacheKey = 'gemini_likert_' . md5(serialize($responses) . $questionText . serialize($statistics) . $language);
            
            if (Cache::has($cacheKey)) {
                return Cache::get($cacheKey);
            }

            $prompt = $this->buildLikertPrompt($responses, $questionText, $statistics, $language);
            
            $response = $this->client->post($this->baseUrl, [
                'headers' => ['Content-Type' => 'application/json'],
                'query' => ['key' => $this->apiKey],
                'json' => [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => [
                        'temperature' => 0.4,
                        'topK' => 32,
                        'topP' => 1,
                        'maxOutputTokens' => 1000,
                    ]
                ],
                'timeout' => 30
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            
            if (isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                $analysisText = $data['candidates'][0]['content']['parts'][0]['text'];
                $analysis = $this->parseAnalysisResult($analysisText, $language);
                
                Cache::put($cacheKey, $analysis, 60 * 24);
                return $analysis;
            }

            return $this->getDefaultAnalysisForLikert($language);

        } catch (\Exception $e) {
            Log::error('Gemini Likert Analysis Error: ' . $e->getMessage());
            return $this->getDefaultAnalysisForLikert($language);
        }
    }

    /**
     * Analyze multiple choice responses using Gemini AI
     */
    public function analyzeChoiceResponses($responses, $questionText, $options, $statistics, $language = 'id')
    {
        if (!$this->isAvailable() || count($responses) < 3) {
            return $this->getDefaultAnalysisForChoice($language);
        }

        try {
            $cacheKey = 'gemini_choice_' . md5(serialize($responses) . $questionText . serialize($options) . serialize($statistics) . $language);
            
            if (Cache::has($cacheKey)) {
                return Cache::get($cacheKey);
            }

            $prompt = $this->buildChoicePrompt($responses, $questionText, $options, $statistics, $language);
            
            $response = $this->client->post($this->baseUrl, [
                'headers' => ['Content-Type' => 'application/json'],
                'query' => ['key' => $this->apiKey],
                'json' => [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => [
                        'temperature' => 0.4,
                        'topK' => 32,
                        'topP' => 1,
                        'maxOutputTokens' => 1000,
                    ]
                ],
                'timeout' => 30
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            
            if (isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                $analysisText = $data['candidates'][0]['content']['parts'][0]['text'];
                $analysis = $this->parseAnalysisResult($analysisText, $language);
                
                Cache::put($cacheKey, $analysis, 60 * 24);
                return $analysis;
            }

            return $this->getDefaultAnalysisForChoice($language);

        } catch (\Exception $e) {
            Log::error('Gemini Choice Analysis Error: ' . $e->getMessage());
            return $this->getDefaultAnalysisForChoice($language);
        }
    }

    /**
     * Analyze rating responses using Gemini AI
     */
    public function analyzeRatingResponses($responses, $questionText, $scale, $statistics, $language = 'id')
    {
        if (!$this->isAvailable() || count($responses) < 3) {
            return $this->getDefaultAnalysisForRating($language);
        }

        try {
            $cacheKey = 'gemini_rating_' . md5(serialize($responses) . $questionText . $scale . serialize($statistics) . $language);
            
            if (Cache::has($cacheKey)) {
                return Cache::get($cacheKey);
            }

            $prompt = $this->buildRatingPrompt($responses, $questionText, $scale, $statistics, $language);
            
            $response = $this->client->post($this->baseUrl, [
                'headers' => ['Content-Type' => 'application/json'],
                'query' => ['key' => $this->apiKey],
                'json' => [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => [
                        'temperature' => 0.4,
                        'topK' => 32,
                        'topP' => 1,
                        'maxOutputTokens' => 1000,
                    ]
                ],
                'timeout' => 30
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            
            if (isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                $analysisText = $data['candidates'][0]['content']['parts'][0]['text'];
                $analysis = $this->parseAnalysisResult($analysisText, $language);
                
                Cache::put($cacheKey, $analysis, 60 * 24);
                return $analysis;
            }

            return $this->getDefaultAnalysisForRating($language);

        } catch (\Exception $e) {
            Log::error('Gemini Rating Analysis Error: ' . $e->getMessage());
            return $this->getDefaultAnalysisForRating($language);
        }
    }

    /**
     * Check if Gemini service is available
     */
    public function isAvailable(): bool
    {
        return !empty($this->apiKey);
    }

    /**
     * Get sentiment color for UI
     */
    public static function getSentimentColor(string $sentiment): string
    {
        switch (strtolower($sentiment)) {
            case 'positif':
            case 'positive':
                return 'success';
            case 'negatif':
            case 'negative':
                return 'danger';
            default:
                return 'warning';
        }
    }

    /**
     * Get sentiment score color for UI
     */
    public static function getScoreColor(float $score): string
    {
        if ($score >= 0.7) return 'success';
        if ($score >= 0.4) return 'warning';
        return 'danger';
    }

    /**
     * Build prompt untuk analisis Likert scale
     */
    private function buildLikertPrompt($responses, $questionText, $statistics, $language)
    {
        $responseData = [];
        foreach ($responses as $response) {
            $responseData[] = $this->getLikertLabel($response->answer);
        }
        $responseCount = implode(', ', array_map(function($label, $count) {
            return "{$label}: {$count}";
        }, array_keys($statistics), $statistics));

        if ($language === 'en') {
            return "As an expert data analyst, please analyze the following Likert scale survey responses for the question: \"{$questionText}\"

Response Distribution:
{$responseCount}

Total Responses: " . count($responses) . "

Please provide a comprehensive analysis in JSON format with the following structure:
{
    \"overall_sentiment\": \"positive/neutral/negative\",
    \"main_themes\": [\"theme1\", \"theme2\", \"theme3\"],
    \"key_insights\": [\"insight1\", \"insight2\", \"insight3\"],
    \"recommendations\": [\"recommendation1\", \"recommendation2\", \"recommendation3\"],
    \"summary\": \"Brief summary of response patterns\",
    \"positive_points\": [\"point1\", \"point2\"],
    \"areas_for_improvement\": [\"area1\", \"area2\"],
    \"sentiment_score\": 0.0-1.0
}

Focus on:
1. Distribution patterns and trends
2. Satisfaction levels and concerns
3. Actionable recommendations based on response patterns
4. Statistical significance of results

Please respond in valid JSON format only.";
        } else {
            return "Sebagai seorang ahli analisis data, silakan analisis respons skala Likert berikut untuk pertanyaan: \"{$questionText}\"

Distribusi Respons:
{$responseCount}

Total Respons: " . count($responses) . "

Berikan analisis komprehensif dalam format JSON dengan struktur berikut:
{
    \"overall_sentiment\": \"positif/netral/negatif\",
    \"main_themes\": [\"tema1\", \"tema2\", \"tema3\"],
    \"key_insights\": [\"insight1\", \"insight2\", \"insight3\"],
    \"recommendations\": [\"rekomendasi1\", \"rekomendasi2\", \"rekomendasi3\"],
    \"summary\": \"Ringkasan singkat pola respons\",
    \"positive_points\": [\"poin1\", \"poin2\"],
    \"areas_for_improvement\": [\"area1\", \"area2\"],
    \"sentiment_score\": 0.0-1.0
}

Fokus pada:
1. Pola distribusi dan tren
2. Tingkat kepuasan dan kekhawatiran
3. Rekomendasi actionable berdasarkan pola respons
4. Signifikansi statistik hasil

Harap respons dalam format JSON yang valid saja.";
        }
    }

    /**
     * Build prompt untuk analisis multiple choice
     */
    private function buildChoicePrompt($responses, $questionText, $options, $statistics, $language)
    {
        $responseCount = implode(', ', array_map(function($option, $count) {
            return "\"{$option}\": {$count}";
        }, array_keys($statistics), $statistics));

        if ($language === 'en') {
            return "As an expert data analyst, please analyze the following multiple choice survey responses for the question: \"{$questionText}\"

Available Options: " . implode(', ', $options) . "

Response Distribution:
{$responseCount}

Total Responses: " . count($responses) . "

Please provide a comprehensive analysis in JSON format with the following structure:
{
    \"overall_sentiment\": \"positive/neutral/negative\",
    \"main_themes\": [\"theme1\", \"theme2\", \"theme3\"],
    \"key_insights\": [\"insight1\", \"insight2\", \"insight3\"],
    \"recommendations\": [\"recommendation1\", \"recommendation2\", \"recommendation3\"],
    \"summary\": \"Brief summary of choice patterns\",
    \"positive_points\": [\"point1\", \"point2\"],
    \"areas_for_improvement\": [\"area1\", \"area2\"],
    \"sentiment_score\": 0.0-1.0
}

Focus on:
1. Popular choices and their implications
2. Underrepresented options and potential reasons
3. Actionable insights from choice patterns
4. Recommendations for improvement

Please respond in valid JSON format only.";
        } else {
            return "Sebagai seorang ahli analisis data, silakan analisis respons pilihan ganda berikut untuk pertanyaan: \"{$questionText}\"

Opsi Tersedia: " . implode(', ', $options) . "

Distribusi Respons:
{$responseCount}

Total Respons: " . count($responses) . "

Berikan analisis komprehensif dalam format JSON dengan struktur berikut:
{
    \"overall_sentiment\": \"positif/netral/negatif\",
    \"main_themes\": [\"tema1\", \"tema2\", \"tema3\"],
    \"key_insights\": [\"insight1\", \"insight2\", \"insight3\"],
    \"recommendations\": [\"rekomendasi1\", \"rekomendasi2\", \"rekomendasi3\"],
    \"summary\": \"Ringkasan singkat pola pilihan\",
    \"positive_points\": [\"poin1\", \"poin2\"],
    \"areas_for_improvement\": [\"area1\", \"area2\"],
    \"sentiment_score\": 0.0-1.0
}

Fokus pada:
1. Pilihan populer dan implikasinya
2. Opsi yang kurang dipilih dan alasan potensial
3. Insight actionable dari pola pilihan
4. Rekomendasi untuk perbaikan

Harap respons dalam format JSON yang valid saja.";
        }
    }

    /**
     * Build prompt untuk analisis rating
     */
    private function buildRatingPrompt($responses, $questionText, $scale, $statistics, $language)
    {
        $average = collect($responses)->avg('answer');
        $responseCount = implode(', ', array_map(function($rating, $count) {
            return "Rating {$rating}: {$count}";
        }, array_keys($statistics), $statistics));

        if ($language === 'en') {
            return "As an expert data analyst, please analyze the following rating survey responses for the question: \"{$questionText}\"

Rating Scale: 1-{$scale}
Average Rating: " . number_format($average, 2) . "

Response Distribution:
{$responseCount}

Total Responses: " . count($responses) . "

Please provide a comprehensive analysis in JSON format with the following structure:
{
    \"overall_sentiment\": \"positive/neutral/negative\",
    \"main_themes\": [\"theme1\", \"theme2\", \"theme3\"],
    \"key_insights\": [\"insight1\", \"insight2\", \"insight3\"],
    \"recommendations\": [\"recommendation1\", \"recommendation2\", \"recommendation3\"],
    \"summary\": \"Brief summary of rating patterns\",
    \"positive_points\": [\"point1\", \"point2\"],
    \"areas_for_improvement\": [\"area1\", \"area2\"],
    \"sentiment_score\": 0.0-1.0
}

Focus on:
1. Rating distribution and trends
2. Performance assessment based on ratings
3. Areas of strength and improvement
4. Actionable recommendations for enhancement

Please respond in valid JSON format only.";
        } else {
            return "Sebagai seorang ahli analisis data, silakan analisis respons rating berikut untuk pertanyaan: \"{$questionText}\"

Skala Rating: 1-{$scale}
Rating Rata-rata: " . number_format($average, 2) . "

Distribusi Respons:
{$responseCount}

Total Respons: " . count($responses) . "

Berikan analisis komprehensif dalam format JSON dengan struktur berikut:
{
    \"overall_sentiment\": \"positif/netral/negatif\",
    \"main_themes\": [\"tema1\", \"tema2\", \"tema3\"],
    \"key_insights\": [\"insight1\", \"insight2\", \"insight3\"],
    \"recommendations\": [\"rekomendasi1\", \"rekomendasi2\", \"rekomendasi3\"],
    \"summary\": \"Ringkasan singkat pola rating\",
    \"positive_points\": [\"poin1\", \"poin2\"],
    \"areas_for_improvement\": [\"area1\", \"area2\"],
    \"sentiment_score\": 0.0-1.0
}

Fokus pada:
1. Distribusi dan tren rating
2. Penilaian performa berdasarkan rating
3. Area kekuatan dan perbaikan
4. Rekomendasi actionable untuk peningkatan

Harap respons dalam format JSON yang valid saja.";
        }
    }

    /**
     * Default analysis untuk Likert scale
     */
    private function getDefaultAnalysisForLikert($language)
    {
        if ($language === 'en') {
            return [
                'overall_sentiment' => 'neutral',
                'main_themes' => ['Response distribution', 'Scale patterns', 'General feedback'],
                'key_insights' => [
                    'Likert scale responses show varied perspectives',
                    'Response patterns indicate mixed satisfaction levels',
                    'Further analysis recommended for deeper insights'
                ],
                'recommendations' => [
                    'Review response distribution for trends',
                    'Consider follow-up questions for context',
                    'Monitor changes in satisfaction over time'
                ],
                'summary' => 'Likert scale analysis completed. AI-powered insights unavailable.',
                'positive_points' => ['Responses collected', 'Scale structure functional'],
                'areas_for_improvement' => ['AI analysis setup', 'Response depth'],
                'sentiment_score' => 0.5,
                'ai_analysis' => false
            ];
        } else {
            return [
                'overall_sentiment' => 'netral',
                'main_themes' => ['Distribusi respons', 'Pola skala', 'Feedback umum'],
                'key_insights' => [
                    'Respons skala Likert menunjukkan perspektif beragam',
                    'Pola respons mengindikasikan tingkat kepuasan campuran',
                    'Disarankan analisis lebih lanjut untuk insight mendalam'
                ],
                'recommendations' => [
                    'Tinjau distribusi respons untuk tren',
                    'Pertimbangkan pertanyaan lanjutan untuk konteks',
                    'Monitor perubahan kepuasan dari waktu ke waktu'
                ],
                'summary' => 'Analisis skala Likert selesai. Insight AI tidak tersedia.',
                'positive_points' => ['Respons terkumpul', 'Struktur skala berfungsi'],
                'areas_for_improvement' => ['Setup analisis AI', 'Kedalaman respons'],
                'sentiment_score' => 0.5,
                'ai_analysis' => false
            ];
        }
    }

    /**
     * Default analysis untuk multiple choice
     */
    private function getDefaultAnalysisForChoice($language)
    {
        if ($language === 'en') {
            return [
                'overall_sentiment' => 'neutral',
                'main_themes' => ['Choice distribution', 'Option preferences', 'Selection patterns'],
                'key_insights' => [
                    'Multiple choice responses show preference patterns',
                    'Some options more popular than others',
                    'Choice distribution provides directional insights'
                ],
                'recommendations' => [
                    'Analyze most and least selected options',
                    'Consider adding more granular choices',
                    'Review option wording for clarity'
                ],
                'summary' => 'Multiple choice analysis completed. AI-powered insights unavailable.',
                'positive_points' => ['Clear choice patterns', 'Options well-utilized'],
                'areas_for_improvement' => ['AI analysis setup', 'Option optimization'],
                'sentiment_score' => 0.5,
                'ai_analysis' => false
            ];
        } else {
            return [
                'overall_sentiment' => 'netral',
                'main_themes' => ['Distribusi pilihan', 'Preferensi opsi', 'Pola seleksi'],
                'key_insights' => [
                    'Respons pilihan ganda menunjukkan pola preferensi',
                    'Beberapa opsi lebih populer dari yang lain',
                    'Distribusi pilihan memberikan insight arah'
                ],
                'recommendations' => [
                    'Analisis opsi yang paling dan paling sedikit dipilih',
                    'Pertimbangkan menambah pilihan yang lebih granular',
                    'Tinjau kata-kata opsi untuk kejelasan'
                ],
                'summary' => 'Analisis pilihan ganda selesai. Insight AI tidak tersedia.',
                'positive_points' => ['Pola pilihan jelas', 'Opsi dimanfaatkan dengan baik'],
                'areas_for_improvement' => ['Setup analisis AI', 'Optimasi opsi'],
                'sentiment_score' => 0.5,
                'ai_analysis' => false
            ];
        }
    }

    /**
     * Default analysis untuk rating
     */
    private function getDefaultAnalysisForRating($language)
    {
        if ($language === 'en') {
            return [
                'overall_sentiment' => 'neutral',
                'main_themes' => ['Rating distribution', 'Performance indicators', 'Satisfaction levels'],
                'key_insights' => [
                    'Rating responses provide quantitative feedback',
                    'Distribution shows performance assessment',
                    'Numeric patterns indicate satisfaction trends'
                ],
                'recommendations' => [
                    'Focus on improving lower-rated areas',
                    'Maintain strengths in higher-rated aspects',
                    'Set targets based on rating distribution'
                ],
                'summary' => 'Rating analysis completed. AI-powered insights unavailable.',
                'positive_points' => ['Quantifiable feedback', 'Clear performance metrics'],
                'areas_for_improvement' => ['AI analysis setup', 'Rating context'],
                'sentiment_score' => 0.5,
                'ai_analysis' => false
            ];
        } else {
            return [
                'overall_sentiment' => 'netral',
                'main_themes' => ['Distribusi rating', 'Indikator performa', 'Tingkat kepuasan'],
                'key_insights' => [
                    'Respons rating memberikan feedback kuantitatif',
                    'Distribusi menunjukkan penilaian performa',
                    'Pola numerik mengindikasikan tren kepuasan'
                ],
                'recommendations' => [
                    'Fokus pada peningkatan area dengan rating rendah',
                    'Pertahankan kekuatan di aspek rating tinggi',
                    'Tetapkan target berdasarkan distribusi rating'
                ],
                'summary' => 'Analisis rating selesai. Insight AI tidak tersedia.',
                'positive_points' => ['Feedback terukur', 'Metrik performa jelas'],
                'areas_for_improvement' => ['Setup analisis AI', 'Konteks rating'],
                'sentiment_score' => 0.5,
                'ai_analysis' => false
            ];
        }
    }

    /**
     * Analyze entire questionnaire using Gemini AI
     */
    public function analyzeQuestionnaire($questionnaire, $allResponses, $language = 'id')
    {
        Log::info('GeminiAnalysisService::analyzeQuestionnaire called', [
            'questionnaire_id' => $questionnaire->id,
            'responses_count' => $allResponses->count(),
            'api_available' => $this->isAvailable(),
            'language' => $language
        ]);

        if (!$this->isAvailable() || $allResponses->count() < 3) {
            Log::warning('AI Analysis skipped', [
                'reason' => !$this->isAvailable() ? 'API not available' : 'Insufficient responses',
                'responses_count' => $allResponses->count(),
                'api_available' => $this->isAvailable()
            ]);
            return $this->getDefaultQuestionnaireAnalysis($language);
        }

        try {
            // Create more specific cache key that includes actual response data
            $responseData = $allResponses->map(function($response) {
                return $response->id . ':' . $response->answer . ':' . $response->created_at;
            })->sort()->implode('|');
            
            $cacheKey = 'gemini_questionnaire_' . md5($questionnaire->id . $responseData . $language);
            
            // Check if we should bypass cache (force refresh)
            $forceRefresh = request()->has('refresh_ai') || request()->has('force_ai');
            
            if (!$forceRefresh && Cache::has($cacheKey)) {
                $cachedResult = Cache::get($cacheKey);
                // Add cache info to result
                $cachedResult['cached'] = true;
                $cachedResult['cache_key'] = $cacheKey;
                return $cachedResult;
            }

            $prompt = $this->buildQuestionnairePrompt($questionnaire, $allResponses, $language);
            
            Log::info('Gemini API Request', [
                'url' => $this->baseUrl,
                'api_key_set' => !empty($this->apiKey),
                'prompt_length' => strlen($prompt)
            ]);
            
            $response = $this->client->post($this->baseUrl, [
                'headers' => ['Content-Type' => 'application/json'],
                'query' => ['key' => $this->apiKey],
                'json' => [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => [
                        'temperature' => 0.4,
                        'topK' => 32,
                        'topP' => 1,
                        'maxOutputTokens' => 1500,
                    ]
                ],
                'timeout' => 30
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            
            Log::info('Gemini API Response', [
                'status_code' => $response->getStatusCode(),
                'has_candidates' => isset($data['candidates']),
                'candidates_count' => isset($data['candidates']) ? count($data['candidates']) : 0,
                'response_data' => $data
            ]);
            
            if (isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                $analysisText = $data['candidates'][0]['content']['parts'][0]['text'];
                Log::info('Gemini Analysis Text', ['text' => substr($analysisText, 0, 200) . '...']);
                
                $analysis = $this->parseAnalysisResult($analysisText, $language);
                
                // Add questionnaire-specific data
                $analysis['questionnaire_id'] = $questionnaire->id;
                $analysis['questionnaire_title'] = $questionnaire->title;
                $analysis['total_responses'] = $allResponses->count();
                $analysis['ai_analysis'] = true;
                
                Log::info('AI Analysis completed successfully', [
                    'sentiment' => $analysis['overall_sentiment'] ?? 'unknown',
                    'themes_count' => count($analysis['main_themes'] ?? []),
                    'insights_count' => count($analysis['key_insights'] ?? [])
                ]);
                
                Cache::put($cacheKey, $analysis, 60 * 24);
                return $analysis;
            }

            Log::warning('Gemini API: No valid response text found', ['response' => $data]);
            return $this->getDefaultQuestionnaireAnalysis($language);

        } catch (\Exception $e) {
            Log::error('Gemini Questionnaire Analysis Error: ' . $e->getMessage());
            return $this->getDefaultQuestionnaireAnalysis($language);
        }
    }

    /**
     * Build prompt untuk analisis kuesioner keseluruhan
     */
    private function buildQuestionnairePrompt($questionnaire, $allResponses, $language)
    {
        // Group responses by question
        $responsesByQuestion = $allResponses->groupBy('question_id');
        
        $questionData = [];
        foreach ($questionnaire->questions as $question) {
            $questionResponses = $responsesByQuestion->get($question->id, collect());
            $questionData[] = [
                'question' => $question->question_text,
                'type' => $question->question_type,
                'responses' => $questionResponses->pluck('answer')->toArray()
            ];
        }

        $questionDataJson = json_encode($questionData, JSON_UNESCAPED_UNICODE);

        if ($language === 'en') {
            return "As an expert data analyst, please analyze the following questionnaire survey data:

Questionnaire: \"{$questionnaire->title}\"
Description: \"{$questionnaire->description}\"
Target Respondents: {$questionnaire->target_respondent}
Total Responses: {$allResponses->count()}

Question Data:
{$questionDataJson}

Please provide a comprehensive analysis in JSON format with the following structure:
{
    \"overall_sentiment\": \"positive/neutral/negative\",
    \"main_themes\": [\"theme1\", \"theme2\", \"theme3\"],
    \"key_insights\": [\"insight1\", \"insight2\", \"insight3\"],
    \"recommendations\": [\"recommendation1\", \"recommendation2\", \"recommendation3\"],
    \"summary\": \"Comprehensive summary of the entire questionnaire\",
    \"positive_points\": [\"point1\", \"point2\"],
    \"areas_for_improvement\": [\"area1\", \"area2\"],
    \"sentiment_score\": 0.0-1.0,
    \"satisfaction_overview\": \"Overall satisfaction assessment\",
    \"priority_actions\": [\"action1\", \"action2\", \"action3\"]
}

Focus on:
1. Overall satisfaction trends across all questions
2. Cross-question patterns and correlations
3. Comprehensive recommendations for improvement
4. Priority areas that need immediate attention
5. Strengths to maintain and build upon

Please respond in valid JSON format only.";
        } else {
            return "Sebagai seorang ahli analisis data, silakan analisis data survei kuesioner berikut:

Kuesioner: \"{$questionnaire->title}\"
Deskripsi: \"{$questionnaire->description}\"
Target Responden: {$questionnaire->target_respondent}
Total Respons: {$allResponses->count()}

Data Pertanyaan:
{$questionDataJson}

Berikan analisis komprehensif dalam format JSON dengan struktur berikut:
{
    \"overall_sentiment\": \"positif/netral/negatif\",
    \"main_themes\": [\"tema1\", \"tema2\", \"tema3\"],
    \"key_insights\": [\"insight1\", \"insight2\", \"insight3\"],
    \"recommendations\": [\"rekomendasi1\", \"rekomendasi2\", \"rekomendasi3\"],
    \"summary\": \"Ringkasan komprehensif seluruh kuesioner\",
    \"positive_points\": [\"poin1\", \"poin2\"],
    \"areas_for_improvement\": [\"area1\", \"area2\"],
    \"sentiment_score\": 0.0-1.0,
    \"satisfaction_overview\": \"Penilaian kepuasan keseluruhan\",
    \"priority_actions\": [\"aksi1\", \"aksi2\", \"aksi3\"]
}

Fokus pada:
1. Tren kepuasan keseluruhan di semua pertanyaan
2. Pola dan korelasi antar pertanyaan
3. Rekomendasi komprehensif untuk perbaikan
4. Area prioritas yang perlu perhatian segera
5. Kekuatan yang perlu dipertahankan dan dikembangkan

Harap respons dalam format JSON yang valid saja.";
        }
    }

    /**
     * Default analysis untuk kuesioner keseluruhan
     */
    private function getDefaultQuestionnaireAnalysis($language)
    {
        // Calculate basic statistics from actual data
        $questionnaire = request()->route('questionnaire');
        $allResponses = collect();
        
        if ($questionnaire && $questionnaire->questions) {
            foreach ($questionnaire->questions as $question) {
                $allResponses = $allResponses->merge($question->responses);
            }
        }
        
        // Calculate average sentiment score from Likert responses
        $likertResponses = $allResponses->where('likert_value', '!=', null);
        $averageScore = $likertResponses->count() > 0 ? $likertResponses->avg('likert_value') : 3.0;
        $sentimentScore = $averageScore / 5.0; // Convert to 0-1 scale
        
        // Determine sentiment based on score
        $sentiment = 'netral';
        if ($sentimentScore >= 0.7) $sentiment = 'positif';
        elseif ($sentimentScore <= 0.4) $sentiment = 'negatif';
        
        // Determine satisfaction level
        $satisfactionLevel = 'Medium';
        if ($sentimentScore >= 0.8) $satisfactionLevel = 'Very High';
        elseif ($sentimentScore >= 0.6) $satisfactionLevel = 'High';
        elseif ($sentimentScore >= 0.4) $satisfactionLevel = 'Medium';
        elseif ($sentimentScore >= 0.2) $satisfactionLevel = 'Low';
        else $satisfactionLevel = 'Very Low';
        
        if ($language === 'en') {
            return [
                'overall_sentiment' => $sentiment === 'positif' ? 'positive' : ($sentiment === 'negatif' ? 'negative' : 'neutral'),
                'main_themes' => ['Overall feedback', 'Service quality', 'User experience', 'General satisfaction'],
                'key_insights' => [
                    'Questionnaire responses show varied perspectives',
                    'Multiple areas of feedback identified across questions',
                    'Further analysis recommended for deeper insights'
                ],
                'recommendations' => [
                    'Review individual question responses for detailed insights',
                    'Consider conducting follow-up surveys for specific areas',
                    'Implement feedback collection improvements',
                    'Monitor satisfaction trends over time'
                ],
                'summary' => 'Comprehensive questionnaire analysis completed. AI-powered insights unavailable.',
                'positive_points' => ['Feedback collected', 'Engagement present', 'Data available for analysis'],
                'areas_for_improvement' => ['AI analysis setup', 'Detailed categorization', 'Response depth'],
                'sentiment_score' => $sentimentScore,
                'satisfaction_overview' => $satisfactionLevel . ' satisfaction levels across different areas',
                'priority_actions' => [
                    'Set up AI analysis for better insights',
                    'Review low-scoring areas',
                    'Maintain high-performing aspects'
                ],
                'ai_analysis' => false,
                'questionnaire_score' => $sentimentScore,
                'respondent_satisfaction' => $satisfactionLevel
            ];
        } else {
            return [
                'overall_sentiment' => $sentiment,
                'main_themes' => ['Feedback keseluruhan', 'Kualitas layanan', 'Pengalaman pengguna', 'Kepuasan umum'],
                'key_insights' => [
                    'Respons kuesioner menunjukkan perspektif beragam',
                    'Teridentifikasi beberapa area feedback di berbagai pertanyaan',
                    'Disarankan analisis lebih lanjut untuk insight mendalam'
                ],
                'recommendations' => [
                    'Tinjau respons pertanyaan individual untuk insight detail',
                    'Pertimbangkan survei lanjutan untuk area spesifik',
                    'Implementasi peningkatan pengumpulan feedback',
                    'Monitor tren kepuasan dari waktu ke waktu'
                ],
                'summary' => 'Analisis kuesioner komprehensif selesai. Insight AI tidak tersedia.',
                'positive_points' => ['Feedback terkumpul', 'Engagement ada', 'Data tersedia untuk analisis'],
                'areas_for_improvement' => ['Setup analisis AI', 'Kategorisasi detail', 'Kedalaman respons'],
                'sentiment_score' => $sentimentScore,
                'satisfaction_overview' => 'Tingkat kepuasan ' . strtolower($satisfactionLevel) . ' di berbagai area',
                'priority_actions' => [
                    'Setup analisis AI untuk insight lebih baik',
                    'Tinjau area dengan skor rendah',
                    'Pertahankan aspek yang berkinerja tinggi'
                ],
                'ai_analysis' => false,
                'questionnaire_score' => $sentimentScore,
                'respondent_satisfaction' => $satisfactionLevel
            ];
        }
    }

    /**
     * Clear AI analysis cache for a specific questionnaire
     */
    public function clearQuestionnaireCache($questionnaireId)
    {
        // For database cache, we'll use a simpler approach
        // Clear all cache keys that start with gemini_questionnaire_
        $clearedCount = 0;
        
        // Try to clear common cache patterns
        $commonKeys = [
            'gemini_questionnaire_' . $questionnaireId,
            'gemini_questionnaire_' . $questionnaireId . '_id',
            'gemini_questionnaire_' . $questionnaireId . '_en',
        ];
        
        foreach ($commonKeys as $key) {
            if (Cache::has($key)) {
                Cache::forget($key);
                $clearedCount++;
            }
        }
        
        // If no specific keys found, clear all cache to be safe
        if ($clearedCount === 0) {
            Cache::flush();
            $clearedCount = 1; // Indicate that all cache was cleared
        }
        
        return $clearedCount;
    }

    /**
     * Clear all AI analysis cache
     */
    public function clearAllAICache()
    {
        // For database cache, we'll clear all cache and let it rebuild
        Cache::flush();
        return 1; // Indicate that cache was cleared
    }

    /**
     * Clear AI cache using database query (more reliable for database cache)
     */
    public function clearAICacheByDatabase($questionnaireId = null)
    {
        try {
            if ($questionnaireId) {
                // Clear specific questionnaire cache
                DB::table('cache')
                    ->where('key', 'like', 'gemini_questionnaire_' . $questionnaireId . '%')
                    ->delete();
                return 1;
            } else {
                // Clear all AI cache
                DB::table('cache')
                    ->where('key', 'like', 'gemini_%')
                    ->delete();
                return 1;
            }
        } catch (\Exception $e) {
            // Fallback to Cache::flush() if database query fails
            Cache::flush();
            return 1;
        }
    }

    /**
     * Get Likert label from numeric value
     */
    private function getLikertLabel($value)
    {
        $labels = [
            1 => 'Sangat Tidak Setuju',
            2 => 'Tidak Setuju', 
            3 => 'Netral',
            4 => 'Setuju',
            5 => 'Sangat Setuju'
        ];
        
        return $labels[$value] ?? "Unknown ({$value})";
    }
}
