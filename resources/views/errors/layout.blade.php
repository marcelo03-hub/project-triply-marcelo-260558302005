<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('code') — @yield('title') | Triply</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #F8FAF9;
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 24px;
            padding: 40px 32px;
            max-width: 480px;
            width: 100%;
            text-align: center;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.06);
        }
        .brand {
            font-size: 22px;
            font-weight: 800;
            color: #047857;
            letter-spacing: -0.025em;
            margin-bottom: 24px;
            display: inline-block;
            text-decoration: none;
        }
        .brand span { color: #f97316; }
        .badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 9999px;
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.06em;
            margin-bottom: 16px;
        }
        h1 {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 10px;
            line-height: 1.25;
        }
        p {
            font-size: 14px;
            color: #64748b;
            line-height: 1.6;
            margin-bottom: 28px;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }
        .btn-primary {
            display: inline-block;
            background: #047857;
            color: #ffffff;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            padding: 12px 22px;
            border-radius: 14px;
            transition: background 0.15s ease;
        }
        .btn-primary:hover { background: #065f46; }
        .btn-secondary {
            display: inline-block;
            background: #f1f5f9;
            color: #334155;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            padding: 12px 20px;
            border-radius: 14px;
        }
        .btn-secondary:hover { background: #e2e8f0; }
    </style>
</head>
<body>
    <main class="card" role="main">
        <a href="{{ url('/') }}" class="brand">🧭 Triply<span>.</span></a>
        <div>
            <span class="badge">ERROR @yield('code')</span>
        </div>
        <h1>@yield('heading')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            <a href="{{ url('/') }}" class="btn-primary">← Kembali ke Beranda</a>
            <a href="{{ url('/destinasi') }}" class="btn-secondary">Jelajahi Destinasi</a>
        </div>
    </main>
</body>
</html>
