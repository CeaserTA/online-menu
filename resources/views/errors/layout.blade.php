<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('code') — @yield('title') | {{ config('restaurant.name', 'Amahoro Restaurant') }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            background: #FBF6EA;
            color: #1D1C15;
            font-family: 'Lato', ui-sans-serif, system-ui, -apple-system, sans-serif;
            display: flex;
            flex-direction: column;
            -webkit-font-smoothing: antialiased;
        }
        .band { width: 100%; height: 12px; overflow: hidden; }
        .band svg { width: 100%; height: 100%; display: block; }
        .wrap {
            flex: 1;
            width: 100%;
            max-width: 480px;
            margin: 0 auto;
            padding: 48px 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            gap: 16px;
        }
        .code {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #7A1F1F;
            background: #F5F0E4;
            border: 1px solid #CAC6BB;
            border-radius: 9999px;
            padding: 6px 14px;
        }
        h1 {
            font-family: 'Libre Baskerville', Georgia, 'Times New Roman', serif;
            font-size: 26px;
            line-height: 34px;
            color: #1F3D2B;
        }
        .divider {
            width: 56px;
            height: 2px;
            background: #B8945A;
            border-radius: 9999px;
        }
        p {
            font-size: 15px;
            line-height: 23px;
            color: #49473E;
            max-width: 360px;
        }
        .btn {
            margin-top: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 24px;
            border-radius: 9999px;
            background: #1F3D2B;
            color: #FFFFFF;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            transition: background-color 150ms ease;
        }
        .btn:hover { background: #162d20; }
        footer {
            padding: 20px 16px;
            text-align: center;
            font-size: 13px;
            color: #49473E;
            border-top: 1px solid #CAC6BB;
            background: #F5F0E4;
        }
    </style>
</head>
<body>
    <div class="band" aria-hidden="true">
        <svg preserveAspectRatio="none" viewBox="0 0 390 12" fill="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <pattern id="err-band" x="0" y="0" width="24" height="12" patternUnits="userSpaceOnUse">
                    <rect width="24" height="12" fill="#1F3D2B" />
                    <polygon points="12,1 23,6 12,11 1,6" fill="#A8492C" />
                    <polygon points="12,3 18,6 12,9 6,6" fill="#B8945A" />
                    <circle cx="12" cy="6" r="1.2" fill="#FBF6EA" />
                </pattern>
            </defs>
            <rect width="390" height="12" fill="url(#err-band)" />
        </svg>
    </div>

    <main class="wrap">
        <span class="code">Error @yield('code')</span>
        <h1>@yield('title')</h1>
        <div class="divider" aria-hidden="true"></div>
        <p>@yield('message')</p>
        @hasSection('action')
            @yield('action')
        @else
            <a href="{{ url('/menu') }}" class="btn">View Menu</a>
        @endif
    </main>

    <footer>
        {{ config('restaurant.name', 'Amahoro Restaurant') }} &middot; {{ config('restaurant.location', 'Kigali, Rwanda') }}
    </footer>
</body>
</html>
