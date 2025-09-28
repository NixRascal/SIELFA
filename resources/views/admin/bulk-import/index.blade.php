@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Bulk Import Pertanyaan</h1>
                <a href="{{ route('admin.questionnaires.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Kembali ke Kuesioner
                </a>
            </div>
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->has('import') || $errors->has('details'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <strong>{{ $errors->first('import') }}</strong>
            @if($errors->has('details'))
                <ul class="mt-2 mb-0">
                    @foreach($errors->get('details') as $detail)
                        @foreach($detail as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    @endforeach
                </ul>
            @endif
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row">
        <!-- Import Form -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-upload me-2"></i>
                        Import Pertanyaan dari Excel
                    </h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.bulk-import.import') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        
                        <div class="mb-3">
                            <label for="questionnaire_id" class="form-label">Kuesioner Target <span class="text-danger">*</span></label>
                            <select class="form-select @error('questionnaire_id') is-invalid @enderror" 
                                    id="questionnaire_id" name="questionnaire_id" required>
                                <option value="">Pilih Kuesioner</option>
                                @foreach(\App\Models\Questionnaire::with('creator')->latest()->get() as $questionnaire)
                                    <option value="{{ $questionnaire->id }}" {{ old('questionnaire_id') == $questionnaire->id ? 'selected' : '' }}>
                                        {{ $questionnaire->title }} ({{ $questionnaire->questions_count ?? $questionnaire->questions->count() }} pertanyaan)
                                    </option>
                                @endforeach
                            </select>
                            @error('questionnaire_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="file" class="form-label">File Excel <span class="text-danger">*</span></label>
                            <input type="file" class="form-control @error('file') is-invalid @enderror" 
                                   id="file" name="file" accept=".xlsx,.xls,.csv" required>
                            @error('file')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">
                                Format yang didukung: Excel (.xlsx, .xls) atau CSV. Maksimal 2MB.
                            </div>
                        </div>

                        <div class="mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="1" 
                                       id="clear_existing" name="clear_existing" {{ old('clear_existing') ? 'checked' : '' }}>
                                <label class="form-check-label" for="clear_existing">
                                    <strong>Hapus semua pertanyaan yang ada</strong>
                                </label>
                            </div>
                            <div class="form-text text-warning">
                                <i class="fas fa-exclamation-triangle me-1"></i>
                                <strong>Perhatian:</strong> Jika dicentang, semua pertanyaan dalam kuesioner akan dihapus dan diganti dengan pertanyaan dari file Excel.
                            </div>
                        </div>

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-upload me-2"></i>Import Pertanyaan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Download Template -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-download me-2"></i>
                        Template Excel
                    </h6>
                </div>
                <div class="card-body">
                    <p class="small">Download template Excel untuk memudahkan pembuatan file import.</p>
                    <a href="{{ route('admin.bulk-import.template') }}" class="btn btn-outline-success w-100">
                        <i class="fas fa-file-excel me-2"></i>Download Template
                    </a>
                </div>
            </div>

            <!-- Format Guide -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Format File Excel
                    </h6>
                </div>
                <div class="card-body">
                    <div class="small">
                        <p><strong>Kolom yang diperlukan:</strong></p>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check text-success me-1"></i> <strong>question_text</strong> - Teks pertanyaan</li>
                            <li><i class="fas fa-check text-success me-1"></i> <strong>question_type</strong> - likert/text/multiple_choice</li>
                            <li><i class="fas fa-check text-success me-1"></i> <strong>order</strong> - Urutan pertanyaan (angka)</li>
                        </ul>
                        
                        <p><strong>Kolom opsional:</strong></p>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-circle text-muted me-1" style="font-size: 6px;"></i> <strong>category</strong> - Kategori pertanyaan</li>
                            <li><i class="fas fa-circle text-muted me-1" style="font-size: 6px;"></i> <strong>is_required</strong> - yes/no</li>
                            <li><i class="fas fa-circle text-muted me-1" style="font-size: 6px;"></i> <strong>options</strong> - Pilihan untuk multiple_choice (pisah dengan |)</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Export Existing -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-file-export me-2"></i>
                        Export Pertanyaan
                    </h6>
                </div>
                <div class="card-body">
                    <p class="small">Export pertanyaan dari kuesioner yang sudah ada untuk dijadikan template.</p>
                    <div class="mb-3">
                        <select class="form-select form-select-sm" id="export_questionnaire">
                            <option value="">Pilih Kuesioner</option>
                            @foreach(\App\Models\Questionnaire::with('creator')->latest()->get() as $questionnaire)
                                <option value="{{ $questionnaire->id }}">
                                    {{ $questionnaire->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <button type="button" class="btn btn-outline-primary w-100" onclick="exportQuestions()">
                        <i class="fas fa-download me-2"></i>Export ke Excel
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function exportQuestions() {
    const select = document.getElementById('export_questionnaire');
    const questionnaireId = select.value;
    
    if (!questionnaireId) {
        alert('Pilih kuesioner terlebih dahulu');
        return;
    }
    
    window.location.href = `/admin/bulk-import/export/${questionnaireId}`;
}

// File input validation
document.getElementById('file').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const fileSize = file.size / 1024 / 1024; // MB
        const allowedTypes = ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 
                             'application/vnd.ms-excel', 
                             'text/csv'];
        
        if (fileSize > 2) {
            alert('File terlalu besar. Maksimal 2MB.');
            e.target.value = '';
            return;
        }
        
        if (!allowedTypes.includes(file.type)) {
            alert('Format file tidak didukung. Gunakan Excel (.xlsx, .xls) atau CSV.');
            e.target.value = '';
            return;
        }
    }
});

// Form submission loading
document.querySelector('form').addEventListener('submit', function() {
    const submitBtn = document.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Importing...';
    submitBtn.disabled = true;
});
</script>
@endpush

@push('styles')
<style>
.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    border: 1px solid rgba(0, 0, 0, 0.125);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid rgba(0, 0, 0, 0.125);
}

.form-check-input:checked {
    background-color: #dc3545;
    border-color: #dc3545;
}

.text-warning {
    color: #856404 !important;
}

.btn-outline-success:hover {
    color: #fff;
    background-color: #28a745;
    border-color: #28a745;
}

.btn-outline-primary:hover {
    color: #fff;
    background-color: #007bff;
    border-color: #007bff;
}
</style>
@endpush
