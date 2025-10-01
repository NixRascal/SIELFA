@extends('layouts.public')

@section('title', 'Sistem Survey Layanan Universitas Bengkulu')

@section('content')
<div class="branda-container">
    <!-- Logo Section -->
    <div class="branda-logo">
        <img src="https://www.unib.ac.id/wp-content/uploads/2021/08/Logo-UNIB-HD-580x580.png" 
             alt="Logo Universitas Bengkulu" 
             class="university-logo-image">
    </div>
    
    <!-- Title Section -->
    <div class="branda-titles">
        <h1 class="main-title">SISTEM SURVEY LAYANAN</h1>
        <h2 class="sub-title">UNIVERSITAS BENGKULU</h2>
    </div>
    
    <!-- Description Section -->
    <div class="branda-description">
        <p class="description-text">
            Sistem informasi evaluasi pembelajaran Universitas Bengkulu. Sebagai Layanan evaluasi kemajuan layanan akademik dan sarana prasarana, membantu untuk mencapai tujuan pembelajaran Universitas Bengkulu.
        </p>
    </div>
    
    <!-- Survey Selection Section -->
    <div class="survey-selection">
        <a href="#surveys" class="start-button">
            <i data-lucide="home" class="me-2"></i>
            Klik Disini Untuk Memulai
        </a>
    </div>
    
    <!-- Footer -->
    <div class="branda-footer">
        <p class="copyright">Copyright© 2025 SIELFA Universitas Bengkulu. All rights reserved.</p>
    </div>
</div>

<!-- Survey List Section -->
<div id="surveys" class="survey-list-section">
    <div class="container">
        <div class="row">
            <div class="col-12">
                <div class="text-center mb-5">
                    <h3 class="survey-section-title">Pilih Survei yang Tersedia</h3>
                    <p class="survey-section-subtitle">Pilih survei yang ingin Anda isi untuk memberikan evaluasi</p>
                </div>
            </div>
        </div>

<div class="row">
    @forelse($questionnaires as $questionnaire)
        <div class="col-lg-6 col-xl-4 mb-4">
            <div class="survey-card h-100">
                <div class="survey-card-header">
                    <div class="survey-icon">
                        @if($questionnaire->icon)
                            <i class="{{ $questionnaire->icon }}"></i>
                        @else
                            <i data-lucide="clipboard-list"></i>
                        @endif
                    </div>
                </div>
                
                <div class="survey-card-body">
                    <h5 class="survey-title">{{ $questionnaire->title }}</h5>
                    
                    @if($questionnaire->description)
                        <p class="survey-description">{{ Str::limit($questionnaire->description, 120) }}</p>
                    @endif
                    
                    <div class="survey-badges">
                        <span class="badge bg-primary">
                            <i data-lucide="users" class="me-1"></i>
                            {{ ucfirst($questionnaire->target_respondent) }}
                        </span>
                        
                        @if($questionnaire->total_responses > 0)
                            <small class="text-muted">
                                <i data-lucide="bar-chart-3" class="me-1"></i>
                                {{ $questionnaire->total_responses }} responden
                            </small>
                        @endif
                    </div>
                    
                    @if($questionnaire->start_date && $questionnaire->end_date)
                        <div class="survey-dates">
                            <small class="text-muted">
                                <i data-lucide="calendar" class="me-1"></i>
                                {{ $questionnaire->start_date->format('d M Y') }} - 
                                {{ $questionnaire->end_date->format('d M Y') }}
                            </small>
                        </div>
                    @endif
                    
                    <div class="survey-actions">
                        <a href="{{ route('survey.show', $questionnaire) }}" 
                           class="btn btn-primary survey-button">
                            <i data-lucide="edit-3" class="me-1"></i>
                            Isi Survei
                        </a>
                        
                        <div class="survey-meta">
                            <small class="text-muted d-block">
                                Dibuat oleh: {{ $questionnaire->creator->name }}
                            </small>
                            <small class="text-muted">
                                {{ $questionnaire->created_at->diffForHumans() }}
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="text-center py-5">
                <div class="card border-0 bg-transparent">
                    <div class="card-body">
                        <i class="fas fa-clipboard-list text-white-50 mb-3" style="font-size: 4rem;"></i>
                        <h4 class="text-white mb-3">Belum Ada Survei Tersedia</h4>
                        <p class="text-white-50">
                            Saat ini belum ada survei yang aktif. Silakan kembali lagi nanti.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    @endforelse
</div>

@if($questionnaires->count() > 0)
    <!-- Statistics Section -->
    <div class="row mt-5">
        <div class="col-12">
            <div class="card bg-white bg-opacity-10 border-0">
                <div class="card-body text-center text-white">
                    <h5 class="card-title mb-3">
                        <i data-lucide="info" class="me-2"></i>
                        Informasi Survei
                    </h5>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <h3 class="fw-bold">{{ $questionnaires->count() }}</h3>
                                <small>Survei Aktif</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <h3 class="fw-bold">{{ $questionnaires->sum('total_responses') }}</h3>
                                <small>Total Responden</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <h3 class="fw-bold">
                                    <i data-lucide="star" class="text-warning"></i>
                                </h3>
                                <small>Evaluasi Berkelanjutan</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection
