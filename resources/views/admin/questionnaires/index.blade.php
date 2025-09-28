@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Kelola Kuesioner</h1>
                <div class="btn-group" role="group">
                    <a href="{{ route('admin.questionnaires.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Buat Kuesioner Baru
                    </a>
                    <a href="{{ route('admin.bulk-import.index') }}" class="btn btn-outline-success">
                        <i class="fas fa-file-excel me-2"></i>Bulk Import
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter dan Search -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" class="row g-3" id="filterForm">
                        <div class="col-md-4">
                            <label class="form-label">Cari Kuesioner</label>
                            <input type="text" class="form-control" name="search" 
                                   value="{{ request('search') }}" placeholder="Masukkan judul kuesioner...">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="">Semua Status</option>
                                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Tidak Aktif</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Target Responden</label>
                            <select class="form-select" name="target">
                                <option value="">Semua Target</option>
                                <option value="mahasiswa" {{ request('target') === 'mahasiswa' ? 'selected' : '' }}>Mahasiswa</option>
                                <option value="dosen" {{ request('target') === 'dosen' ? 'selected' : '' }}>Dosen</option>
                                <option value="staf" {{ request('target') === 'staf' ? 'selected' : '' }}>Staf</option>
                                <option value="alumni" {{ request('target') === 'alumni' ? 'selected' : '' }}>Alumni</option>
                                <option value="stakeholder" {{ request('target') === 'stakeholder' ? 'selected' : '' }}>Stakeholder</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-outline-primary">
                                    <i class="fas fa-search me-1"></i>Filter
                                </button>
                                @if(request()->hasAny(['search', 'status', 'target']))
                                    <a href="{{ route('admin.questionnaires.index') }}" class="btn btn-outline-secondary btn-sm">
                                        <i class="fas fa-times me-1"></i>Reset
                                    </a>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Questionnaires List -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    @if(request()->hasAny(['search', 'status', 'target']))
                        <div class="alert alert-info mb-3">
                            <i class="fas fa-filter me-2"></i>
                            <strong>Filter aktif:</strong>
                            @if(request('search'))
                                Pencarian: "<em>{{ request('search') }}</em>"
                            @endif
                            @if(request('status'))
                                @if(request('search')) | @endif
                                Status: <em>{{ request('status') === 'active' ? 'Aktif' : 'Tidak Aktif' }}</em>
                            @endif
                            @if(request('target'))
                                @if(request('search') || request('status')) | @endif
                                Target: <em>{{ ucfirst(request('target')) }}</em>
                            @endif
                            <span class="ms-2">
                                ({{ $questionnaires->total() }} hasil ditemukan)
                            </span>
                        </div>
                    @endif
                    
                    @if($questionnaires->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Kuesioner</th>
                                        <th>Target</th>
                                        <th>Status</th>
                                        <th>Periode</th>
                                        <th>Responden</th>
                                        <th>Dibuat</th>
                                        <th width="200">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($questionnaires as $questionnaire)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-start">
                                                    <div class="me-3">
                                                        @if($questionnaire->icon)
                                                            <i class="{{ $questionnaire->icon }} text-primary fa-lg"></i>
                                                        @else
                                                            <i class="fas fa-clipboard-list text-primary fa-lg"></i>
                                                        @endif
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold">{{ $questionnaire->title }}</div>
                                                        @if($questionnaire->description)
                                                            <div class="small text-muted">
                                                                {{ Str::limit($questionnaire->description, 80) }}
                                                            </div>
                                                        @endif
                                                        <div class="small text-muted">
                                                            {{ $questionnaire->questions->count() }} pertanyaan
                                                        </div>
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
                                                <div class="text-center">
                                                    <div class="fw-bold">{{ $questionnaire->respondents_count }}</div>
                                                    <div class="small text-muted">responden</div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="small">
                                                    <div>{{ $questionnaire->creator->name }}</div>
                                                    <div class="text-muted">{{ $questionnaire->created_at->format('d M Y') }}</div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('admin.questionnaires.show', $questionnaire) }}" 
                                                       class="btn btn-sm btn-outline-info" title="Lihat Detail">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    
                                                    <a href="{{ route('admin.questionnaires.edit', $questionnaire) }}" 
                                                       class="btn btn-sm btn-outline-warning" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    
                                                    <a href="{{ route('admin.reports.show', $questionnaire) }}" 
                                                       class="btn btn-sm btn-outline-success" title="Lihat Laporan">
                                                        <i class="fas fa-chart-bar"></i>
                                                    </a>
                                                </div>
                                                
                                                <div class="btn-group ms-1" role="group">
                                                    <form action="{{ route('admin.questionnaires.toggle-status', $questionnaire) }}" 
                                                          method="POST" class="d-inline">
                                                        @csrf
                                                        <button type="submit" 
                                                                class="btn btn-sm {{ $questionnaire->is_active ? 'btn-outline-secondary' : 'btn-outline-success' }}"
                                                                title="{{ $questionnaire->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                            <i class="fas {{ $questionnaire->is_active ? 'fa-pause' : 'fa-play' }}"></i>
                                                        </button>
                                                    </form>
                                                    
                                                    <form action="{{ route('admin.questionnaires.destroy', $questionnaire) }}" 
                                                          method="POST" class="d-inline"
                                                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus kuesioner ini?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <div class="d-flex justify-content-center mt-4">
                            {{ $questionnaires->withQueryString()->links() }}
                        </div>
                    @else
                        <div class="text-center py-5">
                            @if(request()->hasAny(['search', 'status', 'target']))
                                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Tidak Ada Hasil</h5>
                                <p class="text-muted">Tidak ditemukan kuesioner yang sesuai dengan filter yang dipilih.</p>
                                <a href="{{ route('admin.questionnaires.index') }}" class="btn btn-outline-primary">
                                    <i class="fas fa-times me-2"></i>Hapus Filter
                                </a>
                            @else
                                <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Belum Ada Kuesioner</h5>
                                <p class="text-muted">Mulai buat kuesioner pertama Anda untuk survei kepuasan layanan.</p>
                                <a href="{{ route('admin.questionnaires.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Buat Kuesioner Baru
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('filterForm');
    const statusSelect = document.querySelector('select[name="status"]');
    const targetSelect = document.querySelector('select[name="target"]');
    const searchInput = document.querySelector('input[name="search"]');
    
    // Auto submit when dropdown changes
    statusSelect.addEventListener('change', function() {
        form.submit();
    });
    
    targetSelect.addEventListener('change', function() {
        form.submit();
    });
    
    // Debounced search input
    let searchTimeout;
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            if (searchInput.value.length >= 3 || searchInput.value.length === 0) {
                form.submit();
            }
        }, 500);
    });
    
    // Show loading state on form submit
    form.addEventListener('submit', function() {
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Loading...';
        submitBtn.disabled = true;
        
        // Re-enable button if form submission fails
        setTimeout(function() {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }, 3000);
    });
});
</script>
@endpush

@push('styles')
<style>
.alert-info {
    border-left: 4px solid #0dcaf0;
}

.table th {
    font-weight: 600;
    background-color: #f8f9fa;
}

.btn-group .btn {
    border-radius: 0;
}

.btn-group .btn:first-child {
    border-top-left-radius: 0.375rem;
    border-bottom-left-radius: 0.375rem;
}

.btn-group .btn:last-child {
    border-top-right-radius: 0.375rem;
    border-bottom-right-radius: 0.375rem;
}

.table-hover tbody tr:hover {
    background-color: rgba(0, 0, 0, 0.025);
}

.badge {
    font-size: 0.75rem;
}

.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    border: 1px solid rgba(0, 0, 0, 0.125);
}

/* Loading animation */
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.fa-spin {
    animation: spin 1s linear infinite;
}
</style>
@endpush
