@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Edit Kuesioner</h1>
                <a href="{{ route('admin.questionnaires.show', $questionnaire) }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Kembali
                </a>
            </div>
        </div>
    </div>

    <form action="{{ route('admin.questionnaires.update', $questionnaire) }}" method="POST" id="questionnaireForm">
        @csrf
        @method('PUT')
        
        <!-- Basic Information -->
        <div class="row">
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-info-circle me-2"></i>
                            Informasi Dasar
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="title" class="form-label">Judul Kuesioner <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('title') is-invalid @enderror" 
                                       id="title" name="title" value="{{ old('title', $questionnaire->title) }}" required>
                                @error('title')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="icon" class="form-label">Ikon (FontAwesome)</label>
                                <input type="text" class="form-control @error('icon') is-invalid @enderror" 
                                       id="icon" name="icon" value="{{ old('icon', $questionnaire->icon) }}" 
                                       placeholder="fas fa-clipboard-list">
                                @error('icon')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Contoh: fas fa-clipboard-list, fas fa-star, fas fa-heart</div>
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label for="description" class="form-label">Deskripsi</label>
                                <textarea class="form-control @error('description') is-invalid @enderror" 
                                          id="description" name="description" rows="3">{{ old('description', $questionnaire->description) }}</textarea>
                                @error('description')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="target_respondent" class="form-label">Target Responden <span class="text-danger">*</span></label>
                                <select class="form-select @error('target_respondent') is-invalid @enderror" 
                                        id="target_respondent" name="target_respondent" required>
                                    <option value="">Pilih Target Responden</option>
                                    @foreach($targetRespondents as $key => $label)
                                        <option value="{{ $key }}" {{ old('target_respondent', $questionnaire->target_respondent) === $key ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('target_respondent')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="start_date" class="form-label">Tanggal Mulai</label>
                                <input type="date" class="form-control @error('start_date') is-invalid @enderror" 
                                       id="start_date" name="start_date" 
                                       value="{{ old('start_date', $questionnaire->start_date?->format('Y-m-d')) }}">
                                @error('start_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="end_date" class="form-label">Tanggal Selesai</label>
                                <input type="date" class="form-control @error('end_date') is-invalid @enderror" 
                                       id="end_date" name="end_date" 
                                       value="{{ old('end_date', $questionnaire->end_date?->format('Y-m-d')) }}">
                                @error('end_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Questions Section -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-question-circle me-2"></i>
                            Pertanyaan Survei
                        </h5>
                        <button type="button" class="btn btn-sm btn-primary" onclick="addQuestion()">
                            <i class="fas fa-plus me-1"></i>Tambah Pertanyaan
                        </button>
                    </div>
                    <div class="card-body">
                        <div id="questionsContainer">
                            <!-- Existing questions will be loaded here -->
                        </div>
                        
                        @error('questions')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Preview -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="fas fa-eye me-2"></i>
                            Pratinjau Ikon
                        </h6>
                    </div>
                    <div class="card-body text-center">
                        <div id="iconPreview" class="mb-3">
                            @if($questionnaire->icon)
                                <i class="{{ $questionnaire->icon }} fa-3x text-primary"></i>
                            @else
                                <i class="fas fa-clipboard-list fa-3x text-primary"></i>
                            @endif
                        </div>
                        <div class="small text-muted">Ikon akan ditampilkan di halaman utama</div>
                    </div>
                </div>

                <!-- Status -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="fas fa-toggle-on me-2"></i>
                            Status Kuesioner
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" 
                                   {{ $questionnaire->is_active ? 'checked' : '' }}
                                   disabled>
                            <label class="form-check-label">
                                Status: <strong>{{ $questionnaire->is_active ? 'Aktif' : 'Tidak Aktif' }}</strong>
                            </label>
                        </div>
                        <div class="small text-muted mt-2">
                            Gunakan tombol toggle di halaman detail untuk mengubah status.
                        </div>
                    </div>
                </div>

                <!-- Tips -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="fas fa-lightbulb me-2"></i>
                            Tips Edit Kuesioner
                        </h6>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled small">
                            <li class="mb-2">
                                <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                                Edit dengan hati-hati jika sudah ada responden
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                Simpan draft sebelum mempublikasikan
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                Test kuesioner sebelum mengaktifkan
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.questionnaires.show', $questionnaire) }}" class="btn btn-secondary">
                        <i class="fas fa-times me-2"></i>Batal
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Simpan Perubahan
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
let questionCount = 0;

// Load existing questions
document.addEventListener('DOMContentLoaded', function() {
    loadExistingQuestions();
    
    // Icon preview
    document.getElementById('icon').addEventListener('input', function() {
        updateIconPreview();
    });
});

function loadExistingQuestions() {
    const existingQuestions = @json($questionnaire->questions->toArray());
    
    existingQuestions.forEach((question, index) => {
        addQuestion(question);
    });
}

function addQuestion(existingQuestion = null) {
    questionCount++;
    const container = document.getElementById('questionsContainer');
    
    const questionData = existingQuestion || {
        question_text: '',
        question_type: 'likert',
        category: '',
        is_required: true
    };
    
    const questionHtml = `
        <div class="question-item border rounded p-3 mb-3" data-question="${questionCount}">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <h6 class="mb-0">Pertanyaan ${questionCount}</h6>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeQuestion(${questionCount})">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
            
            <div class="row">
                <div class="col-md-8 mb-3">
                    <label class="form-label">Teks Pertanyaan <span class="text-danger">*</span></label>
                    <textarea class="form-control" name="questions[${questionCount-1}][question_text]" 
                              rows="2" required placeholder="Masukkan pertanyaan...">${questionData.question_text}</textarea>
                </div>
                
                <div class="col-md-4 mb-3">
                    <label class="form-label">Jenis Pertanyaan</label>
                    <select class="form-select" name="questions[${questionCount-1}][question_type]" 
                            onchange="toggleQuestionOptions(${questionCount})">
                        <option value="likert" ${questionData.question_type === 'likert' ? 'selected' : ''}>Skala Likert (1-5)</option>
                        <option value="text" ${questionData.question_type === 'text' ? 'selected' : ''}>Teks Bebas</option>
                        <option value="multiple_choice" ${questionData.question_type === 'multiple_choice' ? 'selected' : ''}>Pilihan Ganda</option>
                    </select>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">Kategori</label>
                    <input type="text" class="form-control" name="questions[${questionCount-1}][category]" 
                           placeholder="contoh: Layanan Akademik" value="${questionData.category || ''}">
                </div>
                
                <div class="col-md-6 mb-3">
                    <div class="form-check mt-4">
                        <input class="form-check-input" type="checkbox" 
                               name="questions[${questionCount-1}][is_required]" value="1" 
                               ${questionData.is_required ? 'checked' : ''}
                               id="required_${questionCount}">
                        <label class="form-check-label" for="required_${questionCount}">
                            Pertanyaan wajib diisi
                        </label>
                    </div>
                </div>
                
                <div class="col-12" id="options_${questionCount}" style="display: none;">
                    <label class="form-label">Pilihan Jawaban</label>
                    <div class="options-container">
                        <div class="input-group mb-2">
                            <input type="text" class="form-control" placeholder="Pilihan 1">
                            <button type="button" class="btn btn-outline-secondary" onclick="addOption(${questionCount})">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    container.insertAdjacentHTML('beforeend', questionHtml);
    
    // Show options if multiple choice
    if (questionData.question_type === 'multiple_choice') {
        toggleQuestionOptions(questionCount);
    }
}

function removeQuestion(questionId) {
    if (document.querySelectorAll('.question-item').length <= 1) {
        alert('Minimal harus ada satu pertanyaan');
        return;
    }
    
    document.querySelector(`[data-question="${questionId}"]`).remove();
    reorderQuestions();
}

function reorderQuestions() {
    const questions = document.querySelectorAll('.question-item');
    questions.forEach((question, index) => {
        const questionNumber = index + 1;
        question.querySelector('h6').textContent = `Pertanyaan ${questionNumber}`;
        
        // Update name attributes
        const inputs = question.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            const name = input.getAttribute('name');
            if (name && name.includes('questions[')) {
                const newName = name.replace(/questions\[\d+\]/, `questions[${index}]`);
                input.setAttribute('name', newName);
            }
        });
    });
}

function toggleQuestionOptions(questionId) {
    const select = document.querySelector(`[data-question="${questionId}"] select[name*="question_type"]`);
    const optionsDiv = document.getElementById(`options_${questionId}`);
    
    if (select.value === 'multiple_choice') {
        optionsDiv.style.display = 'block';
    } else {
        optionsDiv.style.display = 'none';
    }
}

function addOption(questionId) {
    const container = document.querySelector(`#options_${questionId} .options-container`);
    const optionCount = container.children.length + 1;
    
    const optionHtml = `
        <div class="input-group mb-2">
            <input type="text" class="form-control" placeholder="Pilihan ${optionCount}">
            <button type="button" class="btn btn-outline-danger" onclick="this.parentElement.remove()">
                <i class="fas fa-trash"></i>
            </button>
        </div>
    `;
    
    container.insertAdjacentHTML('beforeend', optionHtml);
}

function updateIconPreview() {
    const iconInput = document.getElementById('icon');
    const preview = document.getElementById('iconPreview');
    
    if (iconInput.value.trim()) {
        preview.innerHTML = `<i class="${iconInput.value} fa-3x text-primary"></i>`;
    } else {
        preview.innerHTML = `<i class="fas fa-clipboard-list fa-3x text-primary"></i>`;
    }
}

// Form submission handler
document.getElementById('questionnaireForm').addEventListener('submit', function(e) {
    const questions = document.querySelectorAll('.question-item');
    
    if (questions.length === 0) {
        e.preventDefault();
        alert('Minimal harus ada satu pertanyaan');
        return;
    }
    
    // Validate required fields
    let isValid = true;
    questions.forEach(question => {
        const textarea = question.querySelector('textarea');
        if (!textarea.value.trim()) {
            isValid = false;
            textarea.classList.add('is-invalid');
        } else {
            textarea.classList.remove('is-invalid');
        }
    });
    
    if (!isValid) {
        e.preventDefault();
        alert('Mohon isi semua pertanyaan yang wajib');
    }
});
</script>
@endpush

@push('styles')
<style>
.question-item {
    background-color: #f8f9fa;
    transition: all 0.3s ease;
}

.question-item:hover {
    background-color: #e9ecef;
}

.options-container .input-group {
    max-width: none;
}

.is-invalid {
    border-color: #dc3545;
}

.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}
</style>
@endpush
