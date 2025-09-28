@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Detail Kuesioner</h1>
                <div>
                    <a href="{{ route('admin.questionnaires.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Kembali
                    </a>
                    <a href="{{ route('admin.questionnaires.edit', $questionnaire) }}" class="btn btn-warning">
                        <i class="fas fa-edit me-2"></i>Edit
                    </a>
                    <a href="{{ route('admin.reports.show', $questionnaire) }}" class="btn btn-success">
                        <i class="fas fa-chart-bar me-2"></i>Lihat Laporan
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Questionnaire Info -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        @if($questionnaire->icon)
                            <i class="{{ $questionnaire->icon }} me-2"></i>
                        @endif
                        {{ $questionnaire->title }}
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            @if($questionnaire->description)
                                <p class="mb-3">{{ $questionnaire->description }}</p>
                            @endif
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>Target Responden:</strong>
                                    <span class="badge bg-info ms-2">{{ ucfirst($questionnaire->target_respondent) }}</span>
                                </div>
                                <div class="col-md-6">
                                    <strong>Status:</strong>
                                    <span class="badge {{ $questionnaire->is_active ? 'bg-success' : 'bg-secondary' }} ms-2">
                                        {{ $questionnaire->is_active ? 'Aktif' : 'Tidak Aktif' }}
                                    </span>
                                </div>
                            </div>
                            
                            @if($questionnaire->start_date && $questionnaire->end_date)
                                <div class="mb-3">
                                    <strong>Periode:</strong>
                                    {{ $questionnaire->start_date->format('d M Y') }} - {{ $questionnaire->end_date->format('d M Y') }}
                                </div>
                            @endif
                            
                            <div class="mb-3">
                                <strong>Dibuat oleh:</strong> {{ $questionnaire->creator->name }}
                                <br>
                                <strong>Tanggal dibuat:</strong> {{ $questionnaire->created_at->format('d M Y H:i') }}
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <h3 class="text-primary">{{ $questionnaire->respondents->count() }}</h3>
                                    <p class="mb-0">Total Responden</p>
                                </div>
                            </div>
                            
                            <div class="card bg-light mt-3">
                                <div class="card-body text-center">
                                    <h3 class="text-info">{{ $questionnaire->questions->count() }}</h3>
                                    <p class="mb-0">Total Pertanyaan</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Questions List -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-question-circle me-2"></i>
                        Daftar Pertanyaan
                    </h5>
                    <span class="badge bg-primary">{{ $questionnaire->questions->count() }} Pertanyaan</span>
                </div>
                <div class="card-body">
                    @if($questionnaire->questions->count() > 0)
                        @php
                            $currentCategory = null;
                        @endphp
                        
                        @foreach($questionnaire->questions as $index => $question)
                            @if($question->category && $question->category !== $currentCategory)
                                @php $currentCategory = $question->category; @endphp
                                <div class="mt-4 mb-3 {{ $index > 0 ? 'border-top pt-4' : '' }}">
                                    <h6 class="text-primary fw-bold">
                                        <i class="fas fa-folder me-1"></i>
                                        {{ $currentCategory }}
                                    </h6>
                                </div>
                            @endif
                            
                            <div class="question-item mb-3 p-3 border rounded {{ $question->is_required ? 'border-primary' : 'border-secondary' }}">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <h6 class="fw-bold mb-2">
                                            {{ $index + 1 }}. {{ $question->question_text }}
                                            @if($question->is_required)
                                                <span class="text-danger">*</span>
                                            @endif
                                        </h6>
                                        
                                        <div class="d-flex gap-3 small text-muted">
                                            <span>
                                                <i class="fas fa-tag me-1"></i>
                                                <strong>Jenis:</strong> 
                                                @switch($question->question_type)
                                                    @case('likert')
                                                        Skala Likert (1-5)
                                                        @break
                                                    @case('text')
                                                        Teks Bebas
                                                        @break
                                                    @case('multiple_choice')
                                                        Pilihan Ganda
                                                        @break
                                                    @default
                                                        {{ ucfirst($question->question_type) }}
                                                @endswitch
                                            </span>
                                            
                                            @if($question->category)
                                                <span>
                                                    <i class="fas fa-folder me-1"></i>
                                                    <strong>Kategori:</strong> {{ $question->category }}
                                                </span>
                                            @endif
                                            
                                            <span>
                                                <i class="fas fa-sort me-1"></i>
                                                <strong>Urutan:</strong> {{ $question->order }}
                                            </span>
                                        </div>
                                        
                                        @if($question->question_type === 'multiple_choice' && $question->options)
                                            <div class="mt-2">
                                                <strong class="small">Pilihan Jawaban:</strong>
                                                <ul class="small mb-0 mt-1">
                                                    @foreach($question->options as $option)
                                                        <li>{{ $option }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif
                                    </div>
                                    
                                    <div class="text-end">
                                        @if($question->is_required)
                                            <span class="badge bg-danger">Wajib</span>
                                        @else
                                            <span class="badge bg-secondary">Opsional</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-question-circle fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Belum Ada Pertanyaan</h5>
                            <p class="text-muted">Tambahkan pertanyaan pada kuesioner ini.</p>
                            <a href="{{ route('admin.questionnaires.edit', $questionnaire) }}" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Tambah Pertanyaan
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Respondents -->
    @if($questionnaire->respondents->count() > 0)
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-users me-2"></i>
                            Responden Terbaru
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Nama</th>
                                        <th>NPM</th>
                                        <th>Jenis</th>
                                        <th>Fakultas</th>
                                        <th>Waktu Submit</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($questionnaire->respondents->take(10) as $respondent)
                                        <tr>
                                            <td>{{ $respondent->name }}</td>
                                            <td>{{ $respondent->npm ?? '-' }}</td>
                                            <td>
                                                <span class="badge bg-info">{{ ucfirst($respondent->respondent_type) }}</span>
                                            </td>
                                            <td>{{ $respondent->faculty ?? '-' }}</td>
                                            <td>{{ $respondent->submitted_at->format('d M Y H:i') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        @if($questionnaire->respondents->count() > 10)
                            <div class="text-center mt-3">
                                <a href="{{ route('admin.reports.show', $questionnaire) }}" class="btn btn-outline-primary">
                                    Lihat Semua Responden
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Quick Actions -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-bolt me-2"></i>
                        Aksi Cepat
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <a href="{{ route('survey.show', $questionnaire) }}" target="_blank" class="btn btn-outline-primary w-100">
                                <i class="fas fa-external-link-alt me-2"></i>
                                Lihat Survei Publik
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="{{ route('admin.questionnaires.edit', $questionnaire) }}" class="btn btn-outline-warning w-100">
                                <i class="fas fa-edit me-2"></i>
                                Edit Kuesioner
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <form action="{{ route('admin.questionnaires.toggle-status', $questionnaire) }}" method="POST" class="w-100">
                                @csrf
                                <button type="submit" class="btn {{ $questionnaire->is_active ? 'btn-outline-secondary' : 'btn-outline-success' }} w-100">
                                    <i class="fas {{ $questionnaire->is_active ? 'fa-pause' : 'fa-play' }} me-2"></i>
                                    {{ $questionnaire->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </div>
                        <div class="col-md-3 mb-3">
                            @if($questionnaire->respondents->count() > 0)
                                <a href="{{ route('admin.reports.show', $questionnaire) }}" class="btn btn-outline-success w-100">
                                    <i class="fas fa-chart-bar me-2"></i>
                                    Lihat Laporan
                                </a>
                            @else
                                <button class="btn btn-outline-secondary w-100" disabled>
                                    <i class="fas fa-chart-bar me-2"></i>
                                    Belum Ada Data
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.question-item {
    background-color: #f8f9fa;
    transition: all 0.3s ease;
}

.question-item:hover {
    background-color: #e9ecef;
    transform: translateY(-2px);
}

.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    border: 1px solid rgba(0, 0, 0, 0.125);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid rgba(0, 0, 0, 0.125);
}

.table th {
    border-top: none;
    font-weight: 600;
}
</style>
@endpush
