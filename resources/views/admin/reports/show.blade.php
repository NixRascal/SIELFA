@extends('layouts.app')

@section('content')
<div class="container">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h1 class="h3 mb-1">Laporan: {{ $questionnaire->title }}</h1>
                    <p class="text-muted mb-0">
                        Target: {{ ucfirst($questionnaire->target_respondent) }} • 
                        Dibuat oleh {{ $questionnaire->creator->name }} • 
                        {{ $questionnaire->created_at->format('d M Y') }}
                    </p>
                </div>
                <div class="btn-group">
                    <a href="{{ route('admin.reports.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i>Kembali
                    </a>
                    <a href="{{ route('admin.reports.export.excel', $questionnaire) }}" class="btn btn-success me-2">
                        <i class="fas fa-file-excel me-1"></i>Excel
                    </a>
                    <a href="{{ route('admin.reports.export.pdf', $questionnaire) }}" class="btn btn-danger me-2">
                        <i class="fas fa-file-pdf me-1"></i>PDF
                    </a>
                    
                    @if(!request()->has('with_ai'))
                    <a href="{{ request()->fullUrlWithQuery(['with_ai' => '1']) }}" class="btn btn-primary">
                        <i class="fas fa-robot me-1"></i>
                        Aktifkan AI Analysis
                    </a>
                    @else
                    <a href="{{ request()->fullUrlWithQuery(['with_ai' => '1', 'refresh_ai' => '1']) }}" class="btn btn-warning me-2">
                        <i class="fas fa-sync-alt me-1"></i>
                        Refresh AI
                    </a>
                    <a href="{{ route('admin.reports.show', $questionnaire) }}" class="btn btn-outline-primary">
                        <i class="fas fa-tachometer-alt me-1"></i>
                        Mode Cepat
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Statistics -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-primary text-white h-100">
                <div class="card-body text-center">
                    <i class="fas fa-users fa-2x mb-2"></i>
                    <h3 class="fw-bold mb-0">{{ $stats['total_respondents'] }}</h3>
                    <small>Total Responden</small>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-info text-white h-100">
                <div class="card-body text-center">
                    <i class="fas fa-question-circle fa-2x mb-2"></i>
                    <h3 class="fw-bold mb-0">{{ $stats['total_questions'] }}</h3>
                    <small>Total Pertanyaan</small>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-success text-white h-100">
                <div class="card-body text-center">
                    <i class="fas fa-percentage fa-2x mb-2"></i>
                    <h3 class="fw-bold mb-0">{{ $stats['completion_rate'] }}%</h3>
                    <small>Tingkat Kelengkapan</small>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-warning text-white h-100">
                <div class="card-body text-center">
                    <i class="fas fa-calendar fa-2x mb-2"></i>
                    <h3 class="fw-bold mb-0">{{ $responseTrend[6]['count'] }}</h3>
                    <small>Responden Hari Ini</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Response Trend Chart -->
        <div class="col-lg-8 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-line me-2"></i>
                        Trend Respons (7 Hari Terakhir)
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="responseTrendChart" style="height: 300px;"></canvas>
                </div>
            </div>
        </div>

        <!-- Respondent Distribution -->
        <div class="col-lg-4 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-pie me-2"></i>
                        Distribusi Responden
                    </h5>
                </div>
                <div class="card-body">
                    @if(!empty($respondentDistribution))
                        <canvas id="respondentDistributionChart" style="height: 300px;"></canvas>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-chart-pie fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Belum ada data responden</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Category Analysis -->
    @if(!empty($categoryAnalytics))
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-layer-group me-2"></i>
                            Analisis per Kategori
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @foreach($categoryAnalytics as $category)
                                <div class="col-lg-4 col-md-6 mb-3">
                                    <div class="card border-left-{{ $category['satisfaction_level']['color'] }} h-100">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="mb-0">{{ $category['category'] }}</h6>
                                                <span class="badge bg-{{ $category['satisfaction_level']['color'] }}">
                                                    {{ $category['satisfaction_level']['label'] }}
                                                </span>
                                            </div>
                                            
                                            <div class="row text-center">
                                                <div class="col-6">
                                                    <div class="h4 fw-bold text-{{ $category['satisfaction_level']['color'] }}">
                                                        {{ $category['average_score'] }}
                                                    </div>
                                                    <small class="text-muted">Rata-rata</small>
                                                </div>
                                                <div class="col-6">
                                                    <div class="h4 fw-bold text-info">
                                                        {{ $category['response_count'] }}
                                                    </div>
                                                    <small class="text-muted">Respons</small>
                                                </div>
                                            </div>
                                            
                                            <div class="progress mt-2" style="height: 8px;">
                                                <div class="progress-bar bg-{{ $category['satisfaction_level']['color'] }}" 
                                                     style="width: {{ ($category['average_score'] / 5) * 100 }}%"></div>
                                            </div>
                                            
                                            <div class="small text-muted mt-1">
                                                {{ $category['question_count'] }} pertanyaan
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- AI Analysis Section untuk SELURUH Questionnaire -->
    @if(isset($aiAnalysis) && $aiAnalysis)
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-primary shadow-sm">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-robot me-2"></i>
                            🤖 Analisis AI - Rangkuman Kuesioner
                            <span class="badge bg-light text-primary ms-2">
                                Google Gemini
                            </span>
                        </h5>
                        <div class="d-flex align-items-center">
                            @if(isset($aiAnalysis['ai_analysis']) && $aiAnalysis['ai_analysis'])
                                <span class="badge bg-success me-2">
                                    <i class="fas fa-check me-1"></i>AI Active
                                </span>
                            @else
                                <span class="badge bg-warning me-2">
                                    <i class="fas fa-exclamation-triangle me-1"></i>Default Analysis
                                </span>
                            @endif
                            @if(request()->has('refresh_ai'))
                                <span class="badge bg-info">
                                    <i class="fas fa-sync-alt me-1"></i>Refreshed
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- Overall Score & Sentiment -->
                        <div class="col-md-6 mb-3">
                            <div class="d-flex align-items-center mb-2">
                                <span class="me-2"><strong>Sentimen Keseluruhan:</strong></span>
                                <span class="badge bg-{{ \App\Services\GeminiAnalysisService::getSentimentColor($aiAnalysis['overall_sentiment']) }} fs-6">
                                    {{ ucfirst($aiAnalysis['overall_sentiment']) }}
                                </span>
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="me-2"><strong>Skor Kuesioner:</strong></span>
                                <div class="progress me-2" style="width: 120px; height: 20px;">
                                    @php
                                        $score = $aiAnalysis['questionnaire_score'] ?? $aiAnalysis['sentiment_score'] ?? 0.5;
                                    @endphp
                                    <div class="progress-bar bg-{{ \App\Services\GeminiAnalysisService::getScoreColor($score) }}" 
                                         style="width: {{ $score * 100 }}%">
                                        {{ number_format($score * 100, 1) }}%
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Respondent Info -->
                        <div class="col-md-6 mb-3">
                            <div class="d-flex align-items-center mb-2">
                                <span class="me-2"><strong>Tingkat Kepuasan:</strong></span>
                                @php
                                    $satisfaction = $aiAnalysis['respondent_satisfaction'] ?? 'Medium';
                                    $satisfactionColor = 'info';
                                    if (strpos(strtolower($satisfaction), 'high') !== false) $satisfactionColor = 'success';
                                    elseif (strpos(strtolower($satisfaction), 'low') !== false) $satisfactionColor = 'danger';
                                @endphp
                                <span class="badge bg-{{ $satisfactionColor }} fs-6">
                                    {{ ucfirst($satisfaction) }}
                                </span>
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="me-2"><strong>Completion Rate:</strong></span>
                                <span class="badge bg-secondary fs-6">
                                    {{ $aiAnalysis['completion_rate'] ?? 'N/A' }}
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Executive Summary -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6><i class="fas fa-summary me-1"></i> Ringkasan Eksekutif:</h6>
                            <small class="text-muted">
                                <i class="fas fa-clock me-1"></i>
                                Analisis: {{ now()->format('d M Y H:i') }}
                                @if(request()->has('refresh_ai'))
                                    <span class="text-success">(Diperbarui)</span>
                                @endif
                            </small>
                        </div>
                        <p class="text-muted bg-light p-3 rounded">{{ $aiAnalysis['summary'] }}</p>
                    </div>
                    
                    <div class="row">
                        <!-- Key Findings -->
                        <div class="col-md-4 mb-3">
                            <h6><i class="fas fa-search me-1 text-primary"></i> Temuan Kunci:</h6>
                            <ul class="list-unstyled">
                                @foreach(($aiAnalysis['key_insights'] ?? []) as $finding)
                                    <li class="mb-1"><i class="fas fa-dot-circle text-primary me-2" style="font-size: 8px;"></i>{{ $finding }}</li>
                                @endforeach
                            </ul>
                        </div>
                        
                        <!-- Strengths -->
                        <div class="col-md-4 mb-3">
                            <h6><i class="fas fa-thumbs-up me-1 text-success"></i> Kekuatan:</h6>
                            <ul class="list-unstyled">
                                @foreach(($aiAnalysis['positive_points'] ?? []) as $strength)
                                    <li class="mb-1"><i class="fas fa-check text-success me-2"></i>{{ $strength }}</li>
                                @endforeach
                            </ul>
                        </div>
                        
                        <!-- Weaknesses -->
                        <div class="col-md-4 mb-3">
                            <h6><i class="fas fa-exclamation-triangle me-1 text-warning"></i> Area Perbaikan:</h6>
                            <ul class="list-unstyled">
                                @foreach(($aiAnalysis['areas_for_improvement'] ?? []) as $weakness)
                                    <li class="mb-1"><i class="fas fa-wrench text-warning me-2"></i>{{ $weakness }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    
                    <!-- Category Insights -->
                    @if(isset($aiAnalysis['category_insights']) && !empty($aiAnalysis['category_insights']))
                    <div class="mb-3">
                        <h6><i class="fas fa-layer-group me-1 text-info"></i> Insight per Kategori:</h6>
                        <div class="row">
                            @foreach($aiAnalysis['category_insights'] as $category => $insight)
                            <div class="col-md-6 mb-2">
                                <div class="alert alert-info py-2">
                                    <strong>{{ $category }}:</strong> {{ $insight }}
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                    
                    <div class="row">
                        <!-- Priority Actions -->
                        <div class="col-md-6 mb-3">
                            <h6><i class="fas fa-flag me-1 text-danger"></i> Aksi Prioritas:</h6>
                            <ol class="mb-0">
                                @foreach(($aiAnalysis['priority_actions'] ?? []) as $action)
                                    <li class="mb-1">{{ $action }}</li>
                                @endforeach
                            </ol>
                        </div>
                        
                        <!-- Recommendations -->
                        <div class="col-md-6 mb-3">
                            <h6><i class="fas fa-lightbulb me-1 text-warning"></i> Rekomendasi:</h6>
                            <ol class="mb-0">
                                @foreach(($aiAnalysis['recommendations'] ?? []) as $recommendation)
                                    <li class="mb-1">{{ $recommendation }}</li>
                                @endforeach
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @elseif(!request()->has('with_ai'))
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-info">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-robot me-2"></i>
                        🤖 Analisis AI - Tersedia
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h6 class="mb-2">Dapatkan Analisis Mendalam dengan AI</h6>
                            <p class="text-muted mb-3">
                                Aktifkan analisis AI untuk mendapatkan rangkuman lengkap, insight mendalam, 
                                dan rekomendasi yang dapat ditindaklanjuti berdasarkan data survei Anda.
                            </p>
                            <div class="d-flex flex-wrap gap-2">
                                <span class="badge bg-light text-dark">
                                    <i class="fas fa-chart-line me-1"></i>Analisis Sentimen
                                </span>
                                <span class="badge bg-light text-dark">
                                    <i class="fas fa-lightbulb me-1"></i>Rekomendasi AI
                                </span>
                                <span class="badge bg-light text-dark">
                                    <i class="fas fa-search me-1"></i>Insight Mendalam
                                </span>
                            </div>
                        </div>
                        <div class="col-md-4 text-center">
                            <button id="activateAI" class="btn btn-primary btn-lg" onclick="activateAIAnalysis()">
                                <i class="fas fa-robot me-2"></i>
                                Aktifkan AI Analysis
                            </button>
                            <div class="small text-muted mt-2">
                                Minimal 3 responden diperlukan
                            </div>
                            
                            <!-- Progress Bar (hidden by default) -->
                            <div id="aiProgressContainer" class="mt-3" style="display: none;">
                                <div class="progress mb-2" style="height: 25px;">
                                    <div id="aiProgressBar" class="progress-bar progress-bar-striped progress-bar-animated" 
                                         role="progressbar" style="width: 0%">
                                        <span id="aiProgressText">Memulai analisis...</span>
                                    </div>
                                </div>
                                <div class="small text-muted">
                                    <i class="fas fa-spinner fa-spin me-1"></i>
                                    <span id="aiStatusText">Menganalisis data survei...</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @else
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Analisis AI tidak tersedia.</strong> 
                Pastikan GEMINI_API_KEY sudah dikonfigurasi dan minimal ada 3 responden yang mengisi survei.
            </div>
        </div>
    </div>
    @endif

    <!-- Question Analysis -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-poll me-2"></i>
                        Analisis Detail per Pertanyaan
                        <small class="text-muted">(Statistik Dasar)</small>
                    </h5>
                </div>
                <div class="card-body">
                    @foreach($questionAnalytics as $index => $analytics)
                        <div class="question-analysis mb-4 {{ !$loop->last ? 'border-bottom pb-4' : '' }}">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="flex-grow-1">
                                    <h6 class="fw-bold mb-1">
                                        {{ $index + 1 }}. {{ $analytics['question']->question_text }}
                                    </h6>
                                    @if($analytics['question']->category)
                                        <span class="badge bg-light text-dark">{{ $analytics['question']->category }}</span>
                                    @endif
                                </div>
                                <div class="text-end">
                                    <div class="small text-muted">
                                        {{ $analytics['total_responses'] }} respons 
                                        ({{ $analytics['response_rate'] }}%)
                                    </div>
                                </div>
                            </div>

                            @if($analytics['question']->question_type === 'likert')
                                <div class="row">
                                    <div class="col-lg-8">
                                        <!-- Likert Distribution Chart -->
                                        <canvas id="questionChart{{ $analytics['question']->id }}" style="height: 200px;"></canvas>
                                    </div>
                                    <div class="col-lg-4">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="h3 fw-bold text-{{ $analytics['satisfaction_level']['color'] }}">
                                                {{ $analytics['average_score'] }}
                                            </div>
                                            <div class="small text-muted">Rata-rata Skor</div>
                                            <div class="badge bg-{{ $analytics['satisfaction_level']['color'] }} mt-2">
                                                {{ $analytics['satisfaction_level']['label'] }}
                                            </div>
                                        </div>
                                        
                                        <!-- Distribution Details -->
                                        <div class="mt-3">
                                            @foreach($analytics['distribution'] as $score => $data)
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <small>{{ $score }}</small>
                                                    <div class="flex-grow-1 mx-2">
                                                        <div class="progress" style="height: 8px;">
                                                            <div class="progress-bar" style="width: {{ $data['percentage'] }}%"></div>
                                                        </div>
                                                    </div>
                                                    <small class="text-muted">{{ $data['percentage'] }}%</small>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                            @elseif($analytics['question']->question_type === 'text')
                                <!-- Text Response Sample -->
                                @if(isset($analytics['text_responses']) && count($analytics['text_responses']) > 0)
                                    <div class="row">
                                        <div class="col-12">
                                            <h6 class="mb-3">Sample Jawaban Teks:</h6>
                                            @foreach($analytics['text_responses'] as $response)
                                                <div class="alert alert-light mb-2">
                                                    <i class="fas fa-quote-left text-muted me-2"></i>
                                                    {{ $response }}
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @else
                                    <div class="text-muted">Belum ada jawaban teks.</div>
                                @endif
                            
                            @elseif($analytics['question']->question_type === 'multiple_choice')
                                <div class="row">
                                    <div class="col-12">
                                        <!-- Multiple Choice Distribution Chart -->
                                        <canvas id="choiceChart{{ $analytics['question']->id }}" style="height: 200px;"></canvas>
                                    </div>
                                </div>
                                
                            @elseif($analytics['question']->question_type === 'rating')
                                <div class="row">
                                    <div class="col-lg-8">
                                        <!-- Rating Distribution Chart -->
                                        <canvas id="ratingChart{{ $analytics['question']->id }}" style="height: 200px;"></canvas>
                                    </div>
                                    <div class="col-lg-4">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="h3 fw-bold text-primary">
                                                {{ $analytics['average_score'] ?? 'N/A' }}
                                            </div>
                                            <div class="small text-muted">Rata-rata Rating</div>
                                            <div class="small text-muted mt-1">
                                                Skala: 1-{{ $analytics['scale'] ?? 5 }}
                                            </div>
                                        </div>
                                        
                                        <!-- Distribution Details -->
                                        @if(isset($analytics['distribution']))
                                            <div class="mt-3">
                                                @foreach($analytics['distribution'] as $score => $data)
                                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                                        <small>{{ $score }}</small>
                                                        <div class="flex-grow-1 mx-2">
                                                            <div class="progress" style="height: 8px;">
                                                                <div class="progress-bar" style="width: {{ $data['percentage'] }}%"></div>
                                                            </div>
                                                        </div>
                                                        <small class="text-muted">{{ $data['percentage'] }}%</small>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            <!-- Analisis AI per-pertanyaan telah dihapus -->
                            <!-- Sekarang menggunakan analisis AI tingkat questionnaire yang lebih holistik -->
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// AI Analysis Progress Bar Functions
function activateAIAnalysis() {
    const button = document.getElementById('activateAI');
    const progressContainer = document.getElementById('aiProgressContainer');
    const progressBar = document.getElementById('aiProgressBar');
    const progressText = document.getElementById('aiProgressText');
    const statusText = document.getElementById('aiStatusText');
    
    // Hide button and show progress
    button.style.display = 'none';
    progressContainer.style.display = 'block';
    
    // Progress steps
    const steps = [
        { progress: 20, text: 'Memulai analisis...', status: 'Mengumpulkan data respons...' },
        { progress: 40, text: 'Memproses data...', status: 'Menganalisis pola respons...' },
        { progress: 60, text: 'Menghubungi AI...', status: 'Mengirim data ke Google Gemini...' },
        { progress: 80, text: 'Menganalisis...', status: 'AI sedang menganalisis data...' },
        { progress: 95, text: 'Menyelesaikan...', status: 'Menyiapkan hasil analisis...' }
    ];
    
    let currentStep = 0;
    
    function updateProgress() {
        if (currentStep < steps.length) {
            const step = steps[currentStep];
            progressBar.style.width = step.progress + '%';
            progressText.textContent = step.text;
            statusText.textContent = step.status;
            currentStep++;
            setTimeout(updateProgress, 800);
        } else {
            // Redirect to AI analysis page
            window.location.href = "{{ request()->fullUrlWithQuery(['with_ai' => '1']) }}";
        }
    }
    
    // Start progress
    setTimeout(updateProgress, 500);
}

document.addEventListener('DOMContentLoaded', function() {
    // Response Trend Chart
    const trendCtx = document.getElementById('responseTrendChart');
    if (trendCtx) {
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: @json(array_column($responseTrend, 'date_formatted')),
                datasets: [{
                    label: 'Responden',
                    data: @json(array_column($responseTrend, 'count')),
                    borderColor: '#007bff',
                    backgroundColor: 'rgba(0, 123, 255, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }

    // Respondent Distribution Chart
    const distributionCtx = document.getElementById('respondentDistributionChart');
    if (distributionCtx && @json(!empty($respondentDistribution))) {
        const distributionData = @json($respondentDistribution);
        new Chart(distributionCtx, {
            type: 'doughnut',
            data: {
                labels: Object.keys(distributionData).map(key => key.charAt(0).toUpperCase() + key.slice(1)),
                datasets: [{
                    data: Object.values(distributionData),
                    backgroundColor: [
                        '#007bff',
                        '#28a745',
                        '#ffc107',
                        '#dc3545',
                        '#6f42c1'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }

    // Question Charts (Likert)
    @foreach($questionAnalytics as $analytics)
        @if($analytics['question']->question_type === 'likert')
            const ctx{{ $analytics['question']->id }} = document.getElementById('questionChart{{ $analytics['question']->id }}');
            if (ctx{{ $analytics['question']->id }}) {
                new Chart(ctx{{ $analytics['question']->id }}, {
                    type: 'bar',
                    data: {
                        labels: ['Sangat Tidak Setuju', 'Tidak Setuju', 'Netral', 'Setuju', 'Sangat Setuju'],
                        datasets: [{
                            label: 'Jumlah Respons',
                            data: @json(array_column($analytics['distribution'], 'count')),
                            backgroundColor: [
                                '#dc3545',
                                '#fd7e14',
                                '#ffc107',
                                '#28a745',
                                '#198754'
                            ]
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    stepSize: 1
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            }
                        }
                    }
                });
            }
        @endif
    @endforeach

    // Multiple Choice Charts
    @foreach($questionAnalytics as $analytics)
        @if($analytics['question']->question_type === 'multiple_choice' && isset($analytics['choice_distribution']))
            const choiceCtx{{ $analytics['question']->id }} = document.getElementById('choiceChart{{ $analytics['question']->id }}');
            if (choiceCtx{{ $analytics['question']->id }}) {
                const choiceData = @json($analytics['choice_distribution']);
                const labels = Object.keys(choiceData);
                const counts = Object.values(choiceData).map(item => item.count);
                const colors = [
                    '#007bff', '#28a745', '#ffc107', '#dc3545', '#6f42c1', 
                    '#20c997', '#fd7e14', '#e83e8c', '#6610f2', '#17a2b8'
                ];

                new Chart(choiceCtx{{ $analytics['question']->id }}, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Jumlah Pilihan',
                            data: counts,
                            backgroundColor: colors.slice(0, labels.length),
                            borderColor: colors.slice(0, labels.length),
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    stepSize: 1
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const total = counts.reduce((a, b) => a + b, 0);
                                        const percentage = total > 0 ? ((context.parsed.y / total) * 100).toFixed(1) : 0;
                                        return `${context.parsed.y} respons (${percentage}%)`;
                                    }
                                }
                            }
                        }
                    }
                });
            }
        @endif
    @endforeach

    // Rating Charts
    @foreach($questionAnalytics as $analytics)
        @if($analytics['question']->question_type === 'rating' && isset($analytics['distribution']))
            const ratingCtx{{ $analytics['question']->id }} = document.getElementById('ratingChart{{ $analytics['question']->id }}');
            if (ratingCtx{{ $analytics['question']->id }}) {
                const ratingData = @json($analytics['distribution']);
                const labels = Object.keys(ratingData).map(key => `Rating ${key}`);
                const counts = Object.values(ratingData).map(item => item.count);
                const colors = ['#dc3545', '#fd7e14', '#ffc107', '#28a745', '#007bff'];

                new Chart(ratingCtx{{ $analytics['question']->id }}, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Jumlah Rating',
                            data: counts,
                            backgroundColor: colors.slice(0, labels.length),
                            borderColor: colors.slice(0, labels.length),
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    stepSize: 1
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const total = counts.reduce((a, b) => a + b, 0);
                                        const percentage = total > 0 ? ((context.parsed.y / total) * 100).toFixed(1) : 0;
                                        return `${context.parsed.y} respons (${percentage}%)`;
                                    }
                                }
                            }
                        }
                    }
                });
            }
        @endif
    @endforeach
});
</script>
@endpush

@push('styles')
<style>
.border-left-primary {
    border-left: 4px solid #007bff !important;
}

.border-left-success {
    border-left: 4px solid #28a745 !important;
}

.border-left-info {
    border-left: 4px solid #17a2b8 !important;
}

.border-left-warning {
    border-left: 4px solid #ffc107 !important;
}

.border-left-danger {
    border-left: 4px solid #dc3545 !important;
}

.border-left-dark {
    border-left: 4px solid #343a40 !important;
}

.question-analysis {
    background: #f8f9fa;
    padding: 1.5rem;
    border-radius: 0.5rem;
    margin-bottom: 1rem;
}

.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}
</style>
@endpush
