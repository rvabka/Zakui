<!DOCTYPE html>
<html lang="pl">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $summary->upload->original_name }}</title>
    <style>
        @page {
            margin: 2cm;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11pt;
            line-height: 1.8;
            color: #1f2937;
        }

        .header {
            border-bottom: 3px solid #4f46e5;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }

        .meta {
            background: #f3f4f6;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 9pt;
            color: #6b7280;
        }

        .meta-row {
            margin-bottom: 5px;
        }

        .meta-label {
            font-weight: bold;
            color: #374151;
        }

        h1 {
            color: #4f46e5;
            font-size: 20pt;
            margin: 0 0 15px 0;
            font-weight: bold;
        }

        h2 {
            color: #6366f1;
            font-size: 16pt;
            margin-top: 25px;
            margin-bottom: 12px;
            font-weight: bold;
            page-break-after: avoid;
        }

        h3 {
            color: #818cf8;
            font-size: 13pt;
            margin-top: 20px;
            margin-bottom: 10px;
            font-weight: bold;
            page-break-after: avoid;
        }

        h4, h5, h6 {
            color: #a5b4fc;
            font-size: 11pt;
            margin-top: 15px;
            margin-bottom: 8px;
            font-weight: bold;
            page-break-after: avoid;
        }

        p {
            margin-bottom: 15px;
            text-align: justify;
            orphans: 3;
            widows: 3;
        }

        ul, ol {
            margin: 15px 0;
            padding-left: 25px;
        }

        li {
            margin-bottom: 8px;
            line-height: 1.6;
        }

        strong {
            font-weight: bold;
            color: #111827;
        }

        em {
            font-style: italic;
        }

        code {
            background: #f3f4f6;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
            font-size: 9pt;
        }

        pre {
            background: #1f2937;
            color: #f3f4f6;
            padding: 12px;
            border-radius: 6px;
            overflow: auto;
            page-break-inside: avoid;
            font-size: 9pt;
            white-space: pre-wrap;
            word-wrap: break-word;
        }

        pre code {
            background: transparent;
            color: inherit;
            padding: 0;
        }

        blockquote {
            border-left: 4px solid #4f46e5;
            padding-left: 15px;
            margin: 15px 0;
            color: #6b7280;
            font-style: italic;
            page-break-inside: avoid;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            page-break-inside: avoid;
        }

        th, td {
            border: 1px solid #e5e7eb;
            padding: 8px;
            text-align: left;
        }

        th {
            background: #f3f4f6;
            font-weight: bold;
        }

        hr {
            border: none;
            border-top: 2px solid #e5e7eb;
            margin: 25px 0;
        }

        .footer {
            margin-top: 40px;
            padding-top: 15px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            font-size: 8pt;
            color: #9ca3af;
        }

        /* Prevent page breaks */
        h1, h2, h3, h4, h5, h6 {
            page-break-after: avoid;
        }

        ul, ol, blockquote, pre {
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $summary->upload->original_name }}</h1>
    </div>

    <div class="meta">
        <div class="meta-row">
            <span class="meta-label">Typ streszczenia:</span>
            @if($summary->type === 'short')
                Krotkie (szybkie)
            @elseif($summary->type === 'medium')
                Srednie (standardowe)
            @else
                Szczegolowe (kompletne)
            @endif
        </div>
        <div class="meta-row">
            <span class="meta-label">Oryginalny plik:</span>
            {{ $summary->upload->original_name }}
        </div>
        <div class="meta-row">
            <span class="meta-label">Wygenerowane:</span>
            {{ $summary->created_at->format('d.m.Y H:i') }}
        </div>
        @if($summary->ai_metadata && isset($summary->ai_metadata['model']))
        <div class="meta-row">
            <span class="meta-label">Model AI:</span>
            {{ $summary->ai_metadata['model'] }}
        </div>
        @endif
    </div>

    <div class="content">
        {!! $renderedContent !!}
    </div>

    <div class="footer">
        Wygenerowano przez Summly - {{ now()->format('d.m.Y H:i') }}
    </div>
</body>
</html>