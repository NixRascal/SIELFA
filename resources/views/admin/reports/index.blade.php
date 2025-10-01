@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="text-4xl font-bold tracking-tight text-balance text-white sm:text-4xl">Laporan Survei</h1>
                <div>
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Kembali ke Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Statistics -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-gradient-primary text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-bold h4 mb-0">{{ $questionnaires->count() }}</div>
                            <div class="small">Total Kuesioner</div>
                        </div>
                        <div class="fa-2x opacity-75">
                            <i class="fas fa-clipboard-list"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-gradient-success text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-bold h4 mb-0">{{ $questionnaires->sum('respondents_count') }}</div>
                            <div class="small">Total Responden</div>
                        </div>
                        <div class="fa-2x opacity-75">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-gradient-info text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-bold h4 mb-0">{{ $questionnaires->sum('questions_count') }}</div>
                            <div class="small">Total Pertanyaan</div>
                        </div>
                        <div class="fa-2x opacity-75">
                            <i class="fas fa-question-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-gradient-warning text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-bold h4 mb-0">
                                {{ $questionnaires->where('respondents_count', '>', 0)->count() }}
                            </div>
                            <div class="small">Kuesioner Aktif</div>
                        </div>
                        <div class="fa-2x opacity-75">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Questionnaires Report List -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-bar me-2"></i>
                        Laporan per Kuesioner
                    </h5>
                </div>
                <div class="card-body">
                    @if($questionnaires->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Kuesioner</th>
                                        <th>Target</th>
                                        <th>Status</th>
                                        <th>Responden</th>
                                        <th>Pertanyaan</th>
                                        <th>Periode</th>
                                        <th width="150">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($questionnaires as $questionnaire)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="me-3">
                                                        @if($questionnaire->icon)
                                                            <i class="{{ $questionnaire->icon }} text-primary fa-lg"></i>
                                                        @else
                                                            <i class="fas fa-clipboard-list text-primary fa-lg"></i>
                                                        @endif
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold"><a href="{{ route('admin.reports.show', $questionnaire) }}" class="text-decoration-none">{{ $questionnaire->title }}</a></div>
                                                        <small class="text-muted">
                                                            Dibuat oleh {{ $questionnaire->creator->name }}
                                                        </small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-info">
                                                    {{ ucfirst($questionnaire->target_respondent) }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge {{ $questionnaire->is_active ? 'bg-success' : 'bg-secondary' }}">
                                                    {{ $questionnaire->is_active ? 'Aktif' : 'Tidak Aktif' }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="text-center">
                                                    <div class="fw-bold text-primary">{{ $questionnaire->respondents_count }}</div>
                                                    <small class="text-muted">responden</small>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="text-center">
                                                    <div class="fw-bold text-info">{{ $questionnaire->questions_count }}</div>
                                                    <small class="text-muted">pertanyaan</small>
                                                </div>
                                            </td>
                                            <td>
                                                @if($questionnaire->start_date && $questionnaire->end_date)
                                                    <div class="small">
                                                        <div>{{ $questionnaire->start_date->format('d M Y') }}</div>
                                                        <div>{{ $questionnaire->end_date->format('d M Y') }}</div>
                                                    </div>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($questionnaire->respondents_count > 0)
                                                    <div class="btn-group w-100" role="group">
                                                        <a href="{{ route('admin.reports.show', $questionnaire) }}" 
                                                           class="btn btn-sm btn-primary" title="Lihat Laporan">
                                                            <i class="fas fa-chart-bar"></i>
                                                        </a>
                                                        
                                                        <a href="{{ route('admin.reports.export.excel', $questionnaire) }}" 
                                                           class="btn btn-sm btn-success" title="Export Excel">
                                                            <i class="fas fa-file-excel"></i>
                                                        </a>
                                                        
                                                        <a href="{{ route('admin.reports.export.pdf', $questionnaire) }}" 
                                                           class="btn btn-sm btn-danger" title="Export PDF">
                                                            <i class="fas fa-file-pdf"></i>
                                                        </a>
                                                    </div>
                                                @else
                                                    <div class="text-center">
                                                        <small class="text-muted">Belum ada data</small>
                                                    </div>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Belum Ada Kuesioner</h5>
                            <p class="text-muted">Buat kuesioner terlebih dahulu untuk melihat laporan.</p>
                            <a href="{{ route('admin.questionnaires.create') }}" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Buat Kuesioner Baru
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($questionnaires->where('respondents_count', '>', 0)->count() > 0)
        <!-- Quick Overview -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="fas fa-tachometer-alt me-2"></i>
                            Ringkasan Cepat
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @foreach($questionnaires->where('respondents_count', '>', 0)->take(3) as $questionnaire)
                                <div class="col-md-4 mb-3">
                                    <div class="border rounded p-3 h-100">
                                        <div class="d-flex align-items-center mb-2">
                                            @if($questionnaire->icon)
                                                <i class="{{ $questionnaire->icon }} text-primary me-2"></i>
                                            @endif
                                            <h6 class="mb-0">{{ Str::limit($questionnaire->title, 30) }}</h6>
                                        </div>
                                        <div class="small text-muted mb-2">
                                            {{ $questionnaire->respondents_count }} responden • 
                                            {{ $questionnaire->questions_count }} pertanyaan
                                        </div>
                                        <div class="progress" style="height: 8px;">
                                            @php
                                                $responseRate = $questionnaire->respondents_count > 0 ? 
                                                    min(100, ($questionnaire->respondents_count / 50) * 100) : 0;
                                            @endphp
                                            <div class="progress-bar bg-primary" style="width: {{ $responseRate }}%"></div>
                                        </div>
                                        <div class="small text-muted mt-1">
                                            Response rate: {{ round($responseRate) }}%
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
</div>
@endsection

@push('styles')
<style>
.bg-gradient-primary {
    background: linear-gradient(45deg, #007bff, #0056b3);
}

.bg-gradient-success {
    background: linear-gradient(45deg, #28a745, #1e7e34);
}

.bg-gradient-info {
    background: linear-gradient(45deg, #17a2b8, #117a8b);
}

.bg-gradient-warning {
    background: linear-gradient(45deg, #ffc107, #d39e00);
}

.table th {
    border-top: none;
    font-weight: 600;
}

.opacity-75 {
    opacity: 0.75;
}
</style>
@endpush
