<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $heading }} | {{ $siteName }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            min-height: 100%;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, "Helvetica Neue", Arial, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            -webkit-font-smoothing: antialiased;
        }
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 24px;
            background-image: radial-gradient(circle at 20% 20%, rgba(99, 102, 241, 0.08), transparent 45%),
                              radial-gradient(circle at 80% 80%, rgba(14, 165, 233, 0.07), transparent 45%);
        }
        .maintenance-card {
            width: 100%;
            max-width: 580px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            padding: 44px 36px;
            text-align: center;
            box-shadow: 0 20px 50px -20px rgba(15, 23, 42, 0.14);
        }
        .maintenance-logo {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 24px;
            max-width: 240px;
        }
        .maintenance-logo img {
            max-height: 54px;
            max-width: 220px;
            width: auto;
            height: auto;
            object-fit: contain;
        }
        .maintenance-logo svg {
            max-height: 54px;
            max-width: 220px;
            width: auto;
            height: auto;
        }
        .maintenance-brand {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 18px;
        }
        .maintenance-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 9999px;
            background: #fef3c7;
            border: 1px solid #fde68a;
            color: #92400e;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            margin-bottom: 18px;
        }
        .maintenance-badge-dot {
            width: 8px;
            height: 8px;
            border-radius: 9999px;
            background: #d97706;
        }
        .maintenance-heading {
            margin: 0 0 14px;
            font-size: clamp(24px, 4vw, 32px);
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #0f172a;
            line-height: 1.2;
        }
        .maintenance-message {
            margin: 0;
            font-size: 15px;
            line-height: 1.7;
            color: #475569;
        }
        .maintenance-message p {
            margin: 0 0 12px;
        }
        .maintenance-message p:last-child {
            margin-bottom: 0;
        }
        .maintenance-message a {
            color: #4f46e5;
            text-decoration: underline;
        }
        @media (prefers-color-scheme: dark) {
            html, body { background: #0f172a; color: #f1f5f9; }
            .maintenance-card { background: #1e293b; border-color: #334155; box-shadow: 0 20px 50px -20px rgba(0, 0, 0, 0.5); }
            .maintenance-heading { color: #f8fafc; }
            .maintenance-message { color: #cbd5e1; }
            .maintenance-brand { color: #94a3b8; }
            .maintenance-badge { background: rgba(217, 119, 6, 0.16); border-color: rgba(245, 158, 11, 0.35); color: #fcd34d; }
        }
    </style>
</head>
<body>
    <main class="maintenance-card" role="main">
        @if(!empty($logo['svg']))
            <div class="maintenance-logo">{!! $logo['svg'] !!}</div>
        @elseif(!empty($logo['url']))
            <div class="maintenance-logo">
                <img src="{{ $logo['url'] }}" alt="{{ $siteName }}">
            </div>
        @else
            <div class="maintenance-brand">{{ $siteName }}</div>
        @endif

        <div>
            <span class="maintenance-badge">
                <span class="maintenance-badge-dot" aria-hidden="true"></span>
                Maintenance Mode
            </span>
        </div>

        <h1 class="maintenance-heading">{{ $heading }}</h1>

        <div class="maintenance-message">
            {!! $message !!}
        </div>
    </main>
</body>
</html>
