@extends('layouts.public')

@section('title', $questionnaire->title . ' - Survei Kepuasan Layanan')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <!-- Header -->
        <div class="card mb-4">
            <div class="card-body text-center">
                <div class="survey-icon mx-auto">
                    @if($questionnaire->icon)
                        <i class="{{ $questionnaire->icon }}"></i>
                    @else
                        <i data-lucide="clipboard-list"></i>
                    @endif
                </div>
                
                <h2 class="fw-bold mb-3">{{ $questionnaire->title }}</h2>
                
                @if($questionnaire->description)
                    <p class="text-muted mb-3">{{ $questionnaire->description }}</p>
                @endif
                
                <div class="d-flex justify-content-center align-items-center gap-3 mb-3">
                    <span class="badge bg-primary">
                        <i data-lucide="users" class="me-1"></i>
                        Target: {{ ucfirst($questionnaire->target_respondent) }}
                    </span>
                    
                    <span class="badge bg-secondary">
                        <i data-lucide="help-circle" class="me-1"></i>
                        {{ $questionnaire->questions->count() }} Pertanyaan
                    </span>
                </div>
                
                @if($questionnaire->start_date && $questionnaire->end_date)
                    <small class="text-muted">
                        <i data-lucide="calendar" class="me-1"></i>
                        Periode: {{ $questionnaire->start_date->format('d M Y') }} - {{ $questionnaire->end_date->format('d M Y') }}
                    </small>
                @endif
            </div>
        </div>

        <!-- Form Survei -->
        <form action="{{ route('survey.submit', $questionnaire) }}" method="POST" id="surveyForm">
            @csrf
            
            <!-- Data Responden -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i data-lucide="user" class="me-2"></i>
                        Data Responden
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" 
                                   id="name" name="name" value="{{ old('name') }}" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="npm" class="form-label">
                                NPM 
                                @if($questionnaire->target_respondent === 'mahasiswa')
                                    <span class="text-danger">*</span>
                                @endif
                            </label>
                            <input type="text" class="form-control @error('npm') is-invalid @enderror" 
                                   id="npm" name="npm" value="{{ old('npm') }}"
                                   {{ $questionnaire->target_respondent === 'mahasiswa' ? 'required' : '' }}>
                            @error('npm')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" 
                                   id="email" name="email" value="{{ old('email') }}">
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="respondent_type" class="form-label">Jenis Responden <span class="text-danger">*</span></label>
                            <select class="form-select @error('respondent_type') is-invalid @enderror" 
                                    id="respondent_type" name="respondent_type" required>
                                <option value="">Pilih Jenis Responden</option>
                                <option value="mahasiswa" {{ old('respondent_type') === 'mahasiswa' ? 'selected' : '' }}>Mahasiswa</option>
                                <option value="dosen" {{ old('respondent_type') === 'dosen' ? 'selected' : '' }}>Dosen</option>
                                <option value="staf" {{ old('respondent_type') === 'staf' ? 'selected' : '' }}>Staf</option>
                                <option value="alumni" {{ old('respondent_type') === 'alumni' ? 'selected' : '' }}>Alumni</option>
                                <option value="stakeholder" {{ old('respondent_type') === 'stakeholder' ? 'selected' : '' }}>Stakeholder</option>
                            </select>
                            @error('respondent_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="faculty" class="form-label">Fakultas</label>
                            <input type="text" class="form-control @error('faculty') is-invalid @enderror" 
                                   id="faculty" name="faculty" value="{{ old('faculty') }}">
                            @error('faculty')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="department" class="form-label">Jurusan/Bagian</label>
                            <input type="text" class="form-control @error('department') is-invalid @enderror" 
                                   id="department" name="department" value="{{ old('department') }}">
                            @error('department')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pertanyaan -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-question-circle me-2"></i>
                        Pertanyaan Survei
                    </h5>
                </div>
                <div class="card-body">
                    @php
                        $currentCategory = null;
                    @endphp
                    
                    @foreach($questionnaire->questions as $index => $question)
                        @if($question->category && $question->category !== $currentCategory)
                            @php $currentCategory = $question->category; @endphp
                            <div class="mt-4 mb-3">
                                <h6 class="text-primary fw-bold border-bottom pb-2">
                                    <i data-lucide="folder" class="me-1"></i>
                                    {{ $currentCategory }}
                                </h6>
                            </div>
                        @endif
                        
                        <div class="question-item mb-4 p-3 border rounded">
                            <div class="question-header mb-3">
                                <h6 class="fw-bold mb-1">
                                    {{ $index + 1 }}. {{ $question->question_text }}
                                    @if($question->is_required)
                                        <span class="text-danger">*</span>
                                    @endif
                                </h6>
                            </div>
                            
                            @if($question->question_type === 'likert')
                                <div class="likert-scale">
                                    <div class="likert-item">
                                        <input type="radio" class="likert-radio form-check-input" 
                                               name="responses[{{ $question->id }}]" value="1" 
                                               id="q{{ $question->id }}_1"
                                               {{ $question->is_required ? 'required' : '' }}>
                                        <label for="q{{ $question->id }}_1" class="likert-label">
                                            Sangat Tidak Setuju
                                        </label>
                                    </div>
                                    <div class="likert-item">
                                        <input type="radio" class="likert-radio form-check-input" 
                                               name="responses[{{ $question->id }}]" value="2" 
                                               id="q{{ $question->id }}_2">
                                        <label for="q{{ $question->id }}_2" class="likert-label">
                                            Tidak Setuju
                                        </label>
                                    </div>
                                    <div class="likert-item">
                                        <input type="radio" class="likert-radio form-check-input" 
                                               name="responses[{{ $question->id }}]" value="3" 
                                               id="q{{ $question->id }}_3">
                                        <label for="q{{ $question->id }}_3" class="likert-label">
                                            Netral
                                        </label>
                                    </div>
                                    <div class="likert-item">
                                        <input type="radio" class="likert-radio form-check-input" 
                                               name="responses[{{ $question->id }}]" value="4" 
                                               id="q{{ $question->id }}_4">
                                        <label for="q{{ $question->id }}_4" class="likert-label">
                                            Setuju
                                        </label>
                                    </div>
                                    <div class="likert-item">
                                        <input type="radio" class="likert-radio form-check-input" 
                                               name="responses[{{ $question->id }}]" value="5" 
                                               id="q{{ $question->id }}_5">
                                        <label for="q{{ $question->id }}_5" class="likert-label">
                                            Sangat Setuju
                                        </label>
                                    </div>
                                </div>
                            @elseif($question->question_type === 'text')
                                <textarea class="form-control" name="responses[{{ $question->id }}]" 
                                          rows="3" placeholder="Masukkan jawaban Anda..."
                                          {{ $question->is_required ? 'required' : '' }}></textarea>
                            @elseif($question->question_type === 'multiple_choice' && $question->options)
                                @foreach($question->options as $optionIndex => $option)
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="radio" 
                                               name="responses[{{ $question->id }}]" 
                                               value="{{ $option }}" 
                                               id="q{{ $question->id }}_opt{{ $optionIndex }}"
                                               {{ $question->is_required ? 'required' : '' }}>
                                        <label class="form-check-label" for="q{{ $question->id }}_opt{{ $optionIndex }}">
                                            {{ $option }}
                                        </label>
                                    </div>
                                @endforeach
                            @endif
                            
                            @error('responses.' . $question->id)
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Submit Button -->
            <div class="text-center mb-4">
                <button type="submit" class="btn btn-primary btn-lg px-5">
                    <i data-lucide="send" class="me-2"></i>
                    Kirim Survei
                </button>
                
                <div class="mt-3">
                    <a href="{{ route('home') }}" class="btn btn-outline-secondary">
                        <i data-lucide="arrow-left" class="me-1"></i>
                        Kembali ke Beranda
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-set respondent type based on target
    const targetRespondent = '{{ $questionnaire->target_respondent }}';
    const respondentTypeSelect = document.getElementById('respondent_type');
    
    if (targetRespondent && respondentTypeSelect.value === '') {
        respondentTypeSelect.value = targetRespondent;
    }
    
    // Form validation
    const form = document.getElementById('surveyForm');
    form.addEventListener('submit', function(e) {
        const requiredQuestions = document.querySelectorAll('[required]');
        let allAnswered = true;
        
        requiredQuestions.forEach(function(question) {
            if (question.type === 'radio') {
                const name = question.name;
                const radioGroup = document.querySelectorAll(`input[name="${name}"]`);
                const isAnswered = Array.from(radioGroup).some(radio => radio.checked);
                
                if (!isAnswered) {
                    allAnswered = false;
                    question.closest('.question-item').classList.add('border-danger');
                } else {
                    question.closest('.question-item').classList.remove('border-danger');
                }
            }
        });
        
        if (!allAnswered) {
            e.preventDefault();
            alert('Mohon jawab semua pertanyaan yang wajib diisi.');
            document.querySelector('.border-danger').scrollIntoView({ 
                behavior: 'smooth', 
                block: 'center' 
            });
        }
    });
});
</script>
@endpush
