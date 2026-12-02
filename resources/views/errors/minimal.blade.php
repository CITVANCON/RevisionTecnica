<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Error') | CITV ANCÓN</title>

    <style>
        :root {
            --citv-green: #2e8b2c;
            --citv-green-dark: #1f631e;
            --citv-green-soft: #43a047;
            --citv-orange: #f28c18;
            --citv-orange-dark: #d17208;
            --citv-ink: #1e2923;
            --citv-muted: #55635b;
            --citv-bg-1: #eef3ee;
            --citv-bg-2: #d8e4d8;
            --citv-border: #d7e0d7;
            --citv-white: #ffffff;
        }

        *, *::before, *::after { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            font-family: "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: var(--citv-ink);
            background:
                radial-gradient(circle at 12% 15%, rgba(46, 139, 44, .14) 0, transparent 36%),
                radial-gradient(circle at 88% 85%, rgba(242, 140, 24, .14) 0, transparent 38%),
                linear-gradient(135deg, var(--citv-bg-1), var(--citv-bg-2));
        }

        .error-card {
            position: relative;
            width: 100%;
            max-width: 560px;
            padding: 44px 34px 34px;
            text-align: center;
            background: var(--citv-white);
            border-radius: 22px;
            box-shadow: 0 25px 60px rgba(30, 41, 35, .16), 0 2px 6px rgba(30, 41, 35, .07);
            overflow: hidden;
            animation: cardIn .65s cubic-bezier(.22, 1, .36, 1) both;
        }

        .error-card::before {
            content: "";
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 6px;
            background: linear-gradient(90deg, var(--citv-green-dark), var(--citv-green), var(--citv-orange));
        }

        .logo {
            display: block;
            width: 240px;
            max-width: 78%;
            height: auto;
            margin: 0 auto 22px;
            animation: float 3.4s ease-in-out infinite;
        }

        .status-code {
            margin: 0;
            font-size: clamp(68px, 15vw, 100px);
            font-weight: 800;
            line-height: 1;
            letter-spacing: -3px;
            background: linear-gradient(180deg, var(--citv-green-soft) 0%, var(--citv-green) 58%, var(--citv-green-dark) 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .divider {
            width: 64px;
            height: 4px;
            margin: 16px auto 18px;
            border-radius: 4px;
            background: var(--citv-orange);
            animation: grow .8s ease .3s both;
        }

        .error-title {
            margin: 0 0 10px;
            font-size: 24px;
            font-weight: 700;
            color: var(--citv-ink);
        }

        .error-message {
            margin: 0 auto 28px;
            max-width: 420px;
            font-size: 16px;
            line-height: 1.65;
            color: var(--citv-muted);
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 158px;
            padding: 13px 24px;
            border-radius: 999px;
            font-size: 15px;
            font-weight: 700;
            text-decoration: none;
            transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease, color .18s ease;
        }

        .btn-primary {
            color: var(--citv-white);
            background: linear-gradient(180deg, var(--citv-green-soft), var(--citv-green-dark));
            box-shadow: 0 6px 16px rgba(46, 139, 44, .28);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(46, 139, 44, .34);
        }

        .btn-ghost {
            color: var(--citv-ink);
            background: var(--citv-white);
            border: 2px solid var(--citv-border);
        }

        .btn-ghost:hover {
            transform: translateY(-2px);
            color: var(--citv-orange-dark);
            border-color: var(--citv-orange);
            box-shadow: 0 10px 22px rgba(242, 140, 24, .2);
        }

        .support {
            margin: 26px 0 0;
            padding-top: 16px;
            border-top: 1px solid #e4ebe4;
            font-size: 13px;
            color: #7c8a82;
        }

        @keyframes cardIn {
            from { opacity: 0; transform: translateY(26px) scale(.98); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50%      { transform: translateY(-6px); }
        }

        @keyframes grow {
            from { width: 0; opacity: 0; }
            to   { width: 64px; opacity: 1; }
        }

        @media (max-width: 520px) {
            .error-card { padding: 38px 22px 28px; }
            .logo { width: 195px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; }
        }
    </style>
</head>
<body>
    <main class="error-card">
        <img src="{{ asset('images/logo.png') }}" alt="CITV ANCÓN" class="logo">

        <h1 class="status-code">@yield('code')</h1>
        <div class="divider"></div>
        <h2 class="error-title">@yield('title')</h2>
        <p class="error-message">@yield('message')</p>

        <div class="actions">
            <a href="{{ url()->previous() ?: url('/') }}" class="btn btn-primary">Volver</a>
            <a href="{{ url('/dashboard') }}" class="btn btn-ghost">Ir al inicio</a>
        </div>

        <p class="support">
            Si el problema continúa, contacta al área de soporte de CITV ANCÓN.
        </p>
    </main>
</body>
</html>