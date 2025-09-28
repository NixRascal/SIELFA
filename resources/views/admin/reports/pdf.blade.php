<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Survei - {{ $questionnaire->title }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #007bff;
            padding-bottom: 15px;
        }
        .header h1 {
            color: #007bff;
            margin: 0;
            font-size: 18px;
        }
        .header h2 {
            color: #666;
            margin: 5px 0 0 0;
            font-size: 14px;
            font-weight: normal;
        }
        .meta-info {
            background: #f8f9fa;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .meta-info table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-info td {
            padding: 5px 0;
            vertical-align: top;
        }
        .meta-info td:first-child {
            font-weight: bold;
            width: 150px;
        }
        .stats-grid {
            display: table;
            width: 100%;
            margin-bottom: 20px;
        }
        .stat-card {
            display: table-cell;
            width: 25%;
            padding: 15px;
            text-align: center;
            background: #f8f9fa;
            margin-right: 10px;
            border-radius: 5px;
        }
        .stat-card h3 {
            color: #007bff;
            font-size: 24px;
            margin: 0;
        }
        .stat-card p {
            margin: 5px 0 0 0;
            color: #666;
            font-size: 11px;
        }
        .section {
            margin-bottom: 25px;
        }
        .section h3 {
            color: #007bff;
            border-bottom: 1px solid #dee2e6;
            padding-bottom: 5px;
            margin-bottom: 15px;
            font-size: 14px;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .table th, .table td {
            border: 1px solid #dee2e6;
            padding: 8px;
            text-align: left;
            font-size: 11px;
        }
        .table th {
            background: #f8f9fa;
            font-weight: bold;
        }
        .table tr:nth-child(even) {
            background: #f9f9f9;
        }
        .badge {
            padding: 2px 6px;
            border-radius: 3px;
            color: white;
            font-size: 10px;
        }
        .badge-success { background: #28a745; }
        .badge-info { background: #17a2b8; }
        .badge-warning { background: #ffc107; color: #212529; }
        .badge-danger { background: #dc3545; }
        .badge-dark { background: #343a40; }
        .progress-bar {
            width: 100%;
            height: 15px;
            background: #e9ecef;
            border-radius: 3px;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            background: #007bff;
        }
        .page-break {
            page-break-before: always;
        }
        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 30px;
            text-align: center;
            font-size: 10px;
            color: #666;
            border-top: 1px solid #dee2e6;
            padding-top: 5px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <h1>LAPORAN SURVEI KEPUASAN LAYANAN</h1>
        <h2>{{ $questionnaire->title }}</h2>
    </div>

    <!-- Meta Information -->
    <div class="meta-info">
        <table>
            <tr>
                <td>Judul Survei:</td>
                <td>{{ $questionnaire->title }}</td>
            </tr>
            @if($questionnaire->description)
            <tr>
                <td>Deskripsi:</td>
                <td>{{ $questionnaire->description }}</td>
            </tr>
            @endif
            <tr>
                <td>Target Responden:</td>
                <td>{{ ucfirst($questionnaire->target_respondent) }}</td>
            </tr>
            <tr>
                <td>Dibuat Oleh:</td>
                <td>{{ $questionnaire->creator->name }}</td>
            </tr>
            <tr>
                <td>Tanggal Dibuat:</td>
                <td>{{ $questionnaire->created_at->format('d M Y H:i') }}</td>
            </tr>
            @if($questionnaire->start_date && $questionnaire->end_date)
            <tr>
                <td>Periode Aktif:</td>
                <td>{{ $questionnaire->start_date->format('d M Y') }} - {{ $questionnaire->end_date->format('d M Y') }}</td>
            </tr>
            @endif
            <tr>
                <td>Status:</td>
                <td>{{ $questionnaire->is_active ? 'Aktif' : 'Tidak Aktif' }}</td>
            </tr>
            <tr>
                <td>Laporan Dibuat:</td>
                <td>{{ $generatedAt }}</td>
            </tr>
        </table>
    </div>

    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3>{{ $stats['total_respondents'] }}</h3>
            <p>Total Responden</p>
        </div>
        <div class="stat-card">
            <h3>{{ $stats['total_questions'] }}</h3>
            <p>Total Pertanyaan</p>
        </div>
        <div class="stat-card">
            <h3>{{ $stats['completion_rate'] }}%</h3>
            <p>Tingkat Kelengkapan</p>
        </div>
        <div class="stat-card">
            <h3>{{ count($categoryAnalytics) }}</h3>
            <p>Kategori Analisis</p>
        </div>
    </div>

    <!-- Respondent Distribution -->
    @if(!empty($respondentDistribution))
    <div class="section">
        <h3>Distribusi Responden</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Jenis Responden</th>
                    <th>Jumlah</th>
                    <th>Persentase</th>
                </tr>
            </thead>
            <tbody>
                @foreach($respondentDistribution as $type => $count)
                <tr>
                    <td>{{ ucfirst($type) }}</td>
                    <td>{{ $count }}</td>
                    <td>{{ $stats['total_respondents'] > 0 ? round(($count / $stats['total_respondents']) * 100, 1) : 0 }}%</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <!-- Category Analysis -->
    @if(!empty($categoryAnalytics))
    <div class="section">
        <h3>Analisis per Kategori</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th>Rata-rata Skor</th>
                    <th>Level Kepuasan</th>
                    <th>Jumlah Pertanyaan</th>
                    <th>Total Respons</th>
                </tr>
            </thead>
            <tbody>
                @foreach($categoryAnalytics as $category)
                <tr>
                    <td>{{ $category['category'] }}</td>
                    <td>{{ $category['average_score'] }}/5.0</td>
                    <td>
                        <span class="badge badge-{{ $category['satisfaction_level']['color'] }}">
                            {{ $category['satisfaction_level']['label'] }}
                        </span>
                    </td>
                    <td>{{ $category['question_count'] }}</td>
                    <td>{{ $category['response_count'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <!-- Question Analysis -->
    <div class="section page-break">
        <h3>Analisis Detail per Pertanyaan</h3>
        @foreach($questionAnalytics as $index => $analytics)
        <div style="margin-bottom: 20px; border: 1px solid #dee2e6; padding: 15px; border-radius: 5px;">
            <h4 style="margin: 0 0 10px 0; color: #007bff; font-size: 12px;">
                Pertanyaan {{ $analytics['question']->order }}: {{ $analytics['question']->question_text }}
            </h4>
            
            <table style="width: 100%; margin-bottom: 10px;">
                <tr>
                    <td style="width: 150px;"><strong>Jenis:</strong></td>
                    <td>{{ ucfirst($analytics['question']->question_type) }}</td>
                </tr>
                @if($analytics['question']->category)
                <tr>
                    <td><strong>Kategori:</strong></td>
                    <td>{{ $analytics['question']->category }}</td>
                </tr>
                @endif
                <tr>
                    <td><strong>Total Respons:</strong></td>
                    <td>{{ $analytics['total_responses'] }}</td>
                </tr>
                <tr>
                    <td><strong>Response Rate:</strong></td>
                    <td>{{ $analytics['response_rate'] }}%</td>
                </tr>
                @if(isset($analytics['average_score']))
                <tr>
                    <td><strong>Rata-rata Skor:</strong></td>
                    <td>{{ $analytics['average_score'] }}/5.0</td>
                </tr>
                <tr>
                    <td><strong>Level Kepuasan:</strong></td>
                    <td>
                        <span class="badge badge-{{ $analytics['satisfaction_level']['color'] }}">
                            {{ $analytics['satisfaction_level']['label'] }}
                        </span>
                    </td>
                </tr>
                @endif
            </table>

            @if($analytics['question']->question_type === 'likert' && isset($analytics['distribution']))
            <div>
                <strong>Distribusi Jawaban Likert:</strong>
                <table class="table" style="margin-top: 5px;">
                    <thead>
                        <tr>
                            <th>Skala</th>
                            <th>Label</th>
                            <th>Jumlah</th>
                            <th>Persentase</th>
                        </tr>
                    </thead>
                    <tbody>
                        @for($i = 1; $i <= 5; $i++)
                        <tr>
                            <td>{{ $i }}</td>
                            <td>
                                @if($i == 1) Sangat Tidak Setuju
                                @elseif($i == 2) Tidak Setuju
                                @elseif($i == 3) Netral
                                @elseif($i == 4) Setuju
                                @else Sangat Setuju
                                @endif
                            </td>
                            <td>{{ $analytics['distribution'][$i]['count'] ?? 0 }}</td>
                            <td>{{ $analytics['distribution'][$i]['percentage'] ?? 0 }}%</td>
                        </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
            @endif

            @if($analytics['question']->question_type === 'multiple_choice' && isset($analytics['choice_distribution']))
            <div style="margin-top: 10px;">
                <strong>Distribusi Pilihan:</strong>
                <table class="table" style="margin-top: 5px;">
                    <thead>
                        <tr>
                            <th>Pilihan</th>
                            <th>Jumlah</th>
                            <th>Persentase</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($analytics['choice_distribution'] as $choice => $data)
                        <tr>
                            <td>{{ $choice }}</td>
                            <td>{{ $data['count'] }}</td>
                            <td>{{ $data['percentage'] }}%</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif

            @if($analytics['question']->question_type === 'rating' && isset($analytics['distribution']))
            <div style="margin-top: 10px;">
                <strong>Distribusi Rating (Skala 1-{{ $analytics['scale'] ?? 5 }}):</strong>
                <table class="table" style="margin-top: 5px;">
                    <thead>
                        <tr>
                            <th>Rating</th>
                            <th>Jumlah</th>
                            <th>Persentase</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($analytics['distribution'] as $rating => $data)
                        <tr>
                            <td>{{ $rating }}</td>
                            <td>{{ $data['count'] }}</td>
                            <td>{{ $data['percentage'] }}%</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif

            @if($analytics['question']->question_type === 'text' && isset($analytics['text_responses']) && $analytics['text_responses']->count() > 0)
            <div style="margin-top: 10px;">
                <strong>Contoh Jawaban Teks:</strong>
                <ul style="margin-top: 5px;">
                    @foreach($analytics['text_responses']->take(5) as $response)
                    <li style="margin-bottom: 3px; font-size: 11px;">{{ $response }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <!-- AI Analysis untuk SEMUA tipe pertanyaan -->
            @if(isset($analytics['ai_analysis']) && $analytics['ai_analysis'])
            <div style="margin-top: 10px;">
                <strong>Analisis AI (Google Gemini - {{ ucfirst($analytics['question']->question_type) }}):</strong>
                <div style="background: #f8f9fa; padding: 10px; margin-top: 5px; border-radius: 3px;">
                    <div style="margin-bottom: 8px;">
                        <strong>Sentimen:</strong> 
                        <span style="padding: 2px 6px; background: 
                            @if($analytics['ai_analysis']['overall_sentiment'] === 'positif' || $analytics['ai_analysis']['overall_sentiment'] === 'positive') #28a745 
                            @elseif($analytics['ai_analysis']['overall_sentiment'] === 'negatif' || $analytics['ai_analysis']['overall_sentiment'] === 'negative') #dc3545 
                            @else #ffc107 @endif; color: white; border-radius: 3px; font-size: 10px;">
                            {{ ucfirst($analytics['ai_analysis']['overall_sentiment']) }}
                        </span>
                        ({{ number_format($analytics['ai_analysis']['sentiment_score'] * 100, 1) }}%)
                    </div>
                    
                    <div style="margin-bottom: 8px;">
                        <strong>Ringkasan:</strong> {{ $analytics['ai_analysis']['summary'] }}
                    </div>
                    
                    <div style="margin-bottom: 8px;">
                        <strong>Tema Utama:</strong> {{ implode(', ', $analytics['ai_analysis']['main_themes']) }}
                    </div>
                    
                    <div style="margin-bottom: 8px;">
                        <strong>Rekomendasi Utama:</strong>
                        <ul style="margin: 3px 0 0 15px; padding: 0;">
                            @foreach(array_slice($analytics['ai_analysis']['recommendations'], 0, 3) as $recommendation)
                            <li style="font-size: 10px; margin-bottom: 2px;">{{ $recommendation }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
            @endif
        </div>
        @endforeach
    </div>

    <!-- Footer -->
    <div class="footer">
        <p>Sistem Informasi Kepuasan Layanan Fakultas • {{ now()->format('d M Y H:i:s') }}</p>
    </div>
</body>
</html>
