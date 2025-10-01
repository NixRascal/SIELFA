@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="page-title">Dashboard Admin</h1>
                <p class="page-subtitle">Selamat datang di panel administrasi sistem survey layanan Universitas Bengkulu</p>
            </div>
            <div>
                <a href="{{ route('admin.questionnaires.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Buat Kuesioner Baru
                </a>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stats-card primary">
                <div class="stats-number">{{ $stats['total_questionnaires'] }}</div>
                <div class="stats-label">Total Kuesioner</div>
                <i class="fas fa-clipboard-list stats-icon"></i>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stats-card success">
                <div class="stats-number">{{ $stats['active_questionnaires'] }}</div>
                <div class="stats-label">Kuesioner Aktif</div>
                <i class="fas fa-check-circle stats-icon"></i>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stats-card info">
                <div class="stats-number">{{ $stats['total_responses'] }}</div>
                <div class="stats-label">Total Responden</div>
                <i class="fas fa-users stats-icon"></i>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stats-card warning">
                <div class="stats-number">{{ $stats['total_questions'] }}</div>
                <div class="stats-label">Total Jawaban</div>
                <i class="fas fa-question-circle stats-icon"></i>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Recent Questionnaires -->
        <div class="col-lg-8 mb-4">
            <div class="admin-card">
                <div class="admin-card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-clipboard-list me-2"></i>
                        Kuesioner Terbaru
                    </h5>
                    <a href="{{ route('admin.questionnaires.index') }}" class="btn btn-outline-primary">
                        Lihat Semua
                    </a>
                </div>
                <div class="admin-card-body">
                    @forelse($recent_questionnaires as $questionnaire)
                        <div class="recent-item">
                            <div class="d-flex align-items-center">
                                <div class="recent-item-icon">
                                    @if($questionnaire->icon)
                                        <i class="{{ $questionnaire->icon }}"></i>
                                    @else
                                        <i class="fas fa-clipboard-list"></i>
                                    @endif
                                </div>
                                <div class="recent-item-content">
                                    <div class="recent-item-title">{{ $questionnaire->title }}</div>
                                    <div class="recent-item-meta">
                                        Target: {{ ucfirst($questionnaire->target_respondent) }} • 
                                        Dibuat {{ $questionnaire->created_at->diffForHumans() }}
                                    </div>
                                </div>
                                <div class="text-end">
                                    <span class="badge {{ $questionnaire->is_active ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $questionnaire->is_active ? 'Aktif' : 'Tidak Aktif' }}
                                    </span>
                                    <div class="small text-muted mt-1">
                                        {{ $questionnaire->total_responses }} responden
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-clipboard-list fa-3x mb-3 opacity-50"></i>
                            <p>Belum ada kuesioner yang dibuat</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Respondent Distribution & Recent Responses -->
        <div class="col-lg-4">
            <!-- Respondent Distribution -->
            @if(!empty($respondent_distribution))
                <div class="admin-card mb-4">
                    <div class="admin-card-header">
                        <h6 class="mb-0">
                            <i class="fas fa-chart-pie me-2"></i>
                            Distribusi Responden
                        </h6>
                    </div>
                    <div class="admin-card-body">
                        @foreach($respondent_distribution as $type => $count)
                            <div class="distribution-item">
                                <span class="distribution-label">{{ ucfirst($type) }}</span>
                                <span class="distribution-count">{{ $count }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Recent Responses -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-clock me-2"></i>
                        Responden Terbaru
                    </h6>
                </div>
                <div class="admin-card-body" style="max-height: 400px; overflow-y: auto;">
                    @forelse($recent_responses as $response)
                        <div class="recent-item">
                            <div class="d-flex align-items-start">
                                <div class="me-3">
                                    <i class="fas fa-user-circle text-muted"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="recent-item-title">{{ $response->name }}</div>
                                    <div class="recent-item-meta">
                                        {{ Str::limit($response->questionnaire->title, 30) }}
                                    </div>
                                    <div class="recent-item-meta">
                                        {{ $response->submitted_at->diffForHumans() }}
                                    </div>
                                </div>
                                <div>
                                    <span class="badge bg-light text-dark">
                                        {{ ucfirst($response->respondent_type) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-user-clock fa-2x mb-2 opacity-50"></i>
                            <p class="small">Belum ada responden</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
