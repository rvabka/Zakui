<!DOCTYPE html>
<html lang="pl">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $summary->upload->original_name }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11pt;
            line-height: 1.8;
            color: #1f2937;
            margin: 2cm;
        }

        .header {
            border-bottom: 3px solid #4f46e5;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }

        h1 {
            color: #4f46e5;
            font-size: 18pt;
            margin: 0;
            font-weight: bold;
        }

        .meta {
            background: #f9fafb;
            padding: 15px;
            margin-bottom: 25px;
            font-size: 9pt;
            color: #6b7280;
            border: 1px solid #e5e7eb;
        }

        .meta-row {
            margin-bottom: 5px;
        }

        p {
            margin-bottom: 15px;
            text-align: justify;
        }

        .footer {
            margin-top: 40px;
            padding-top: 15px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            font-size: 8pt;
            color: #9ca3af;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $summary->upload->original_name }}</h1>
    </div>

    <div class="meta">
        <div class="meta-row">
            <strong>Typ:</strong>
            @if($summary->type === 'short')
                Krotkie
            @elseif($summary->type === 'medium')
                Srednie
            @else
                Szczegolowe
            @endif
        </div>
        <div class="meta-row">
            <strong>Wygenerowane:</strong> {{ $summary->created_at->format('d.m.Y H:i') }}
        </div>
    </div>

    <div class="content">
        @foreach($paragraphs as $paragraph)
            @if(trim($paragraph))
                <p>{{ $paragraph }}</p>
            @endif
        @endforeach
    </div>

    <div class="footer">
        Wygenerowano przez Summly - {{ now()->format('d.m.Y H:i') }}
    </div>
</body>
</html>