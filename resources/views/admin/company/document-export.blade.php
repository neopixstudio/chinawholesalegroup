<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} - {{ $companyName }}</title>
    <style>
        @page {
            size: A4;
            margin: 25mm 20mm 25mm 20mm;
        }
        @media print {
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            font-size: 13px;
            line-height: 1.6;
            color: #1f2937;
            margin: 0;
            padding: 24px;
        }
        .header {
            border-bottom: 2px solid #0d9488;
            padding-bottom: 16px;
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .company-title {
            font-size: 22px;
            font-weight: 800;
            color: #0f766e;
        }
        .company-meta {
            font-size: 11px;
            color: #6b7280;
            margin-top: 4px;
        }
        .doc-badge {
            background: #f0fdfa;
            border: 1px solid #ccfbf1;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 24px;
        }
        .doc-badge h1 {
            font-size: 18px;
            font-weight: 700;
            color: #115e59;
            margin: 0;
        }
        .content {
            font-size: 13px;
            color: #374151;
            line-height: 1.7;
        }
        .content h1, .content h2, .content h3 { color: #111827; margin-top: 20px; }
        .content p { margin-bottom: 12px; }
        .content table { width: 100%; border-collapse: collapse; margin-bottom: 16px; font-size: 12px; }
        .content th, .content td { border: 1px solid #e5e7eb; padding: 8px 10px; text-align: left; }
        .content th { background-color: #f9fafb; font-weight: 600; }
        .content blockquote { border-left: 4px solid #0d9488; padding-left: 12px; color: #4b5563; font-style: italic; }
        .footer {
            margin-top: 48px;
            padding-top: 16px;
            border-top: 1px solid #e5e7eb;
            font-size: 11px;
            color: #9ca3af;
            text-align: center;
        }
        .action-bar {
            position: fixed;
            top: 16px;
            right: 16px;
            background: white;
            padding: 8px 12px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            display: flex;
            gap: 8px;
            z-index: 1000;
        }
        .btn {
            background: #0d9488;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }
        .btn:hover { background: #0f766e; }
        .btn-secondary { background: #6b7280; }
        .btn-secondary:hover { background: #4b5563; }
    </style>
</head>
<body>
    @if (!empty($autoPrint))
    <div class="action-bar no-print">
        <button class="btn" onclick="window.print()">Print / Save as PDF</button>
        <button class="btn btn-secondary" onclick="window.close()">Close</button>
    </div>
    @endif

    <div class="header">
        <div>
            <div class="company-title">{{ $companyName }}</div>
            <div class="company-meta">
                @php
                    $meta = array_filter([
                        !empty($company['company_registration_no']) ? 'RJSC: ' . $company['company_registration_no'] : null,
                        !empty($company['company_tin']) ? 'TIN: ' . $company['company_tin'] : null,
                        !empty($company['company_bin']) ? 'BIN: ' . $company['company_bin'] : null,
                    ]);
                @endphp
                {{ implode(' • ', $meta) }}
            </div>
            @if(!empty($company['company_address']))
                <div class="company-meta">{{ $company['company_address'] }}</div>
            @endif
        </div>
        <div style="text-align: right; font-size: 11px; color: #9ca3af;">
            Generated: {{ date('F j, Y') }}
        </div>
    </div>

    <div class="doc-badge">
        <h1>{{ $title }}</h1>
    </div>

    <div class="content">
        @if(!empty($content))
            {!! \App\Support\HtmlSanitizer::clean($content) !!}
        @else
            <p><em>No document content has been recorded yet.</em></p>
        @endif
    </div>

    <div class="footer">
        Official Company Documentation &bull; {{ $companyName }} &bull; Confirmed and Registered
    </div>

    @if (!empty($autoPrint))
    <script>
        window.onload = function() {
            setTimeout(function() { window.print(); }, 400);
        };
    </script>
    @endif
</body>
</html>

