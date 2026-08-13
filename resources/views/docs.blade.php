@php
    /**
     * Kairi's skin over Scramble's Stoplight Elements renderer.
     *
     * Elements is a web component we cannot template, so branding happens in
     * two places: the chrome around it (the bar below) and the CSS custom
     * properties it reads for colour and type.
     */
    $specArray = json_decode(json_encode($spec), true) ?: [];
    $version = data_get($specArray, 'info.version') ?: config('scramble.info.version', '0.0.1');
    $baseUrl = data_get($specArray, 'servers.0.url') ?: url('/');
    $theme = $config->renderer()->get('theme', 'light');
@endphp
<!doctype html>
<html lang="en" data-theme="{{ $theme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="color-scheme" content="light dark">
    <title>{{ $config->get('ui.title') ?? config('app.name').' — API Reference' }}</title>
    <meta name="description" content="Kairi API reference: turn a saved reel into a bookable trip in Jamaica.">

    <link rel="icon" type="image/png" href="{{ url('/character.png') }}">
    <link rel="apple-touch-icon" href="{{ url('/character.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap">

    <script src="https://unpkg.com/@stoplight/elements@8.4.2/web-components.min.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/@stoplight/elements@8.4.2/styles.min.css">

    <script>
        const originalFetch = window.fetch;

        // intercept TryIt requests and add the XSRF-TOKEN header,
        // which is necessary for Sanctum cookie-based authentication to work correctly
        window.fetch = (url, options) => {
            const CSRF_TOKEN_COOKIE_KEY = "XSRF-TOKEN";
            const CSRF_TOKEN_HEADER_KEY = "X-XSRF-TOKEN";
            const getCookieValue = (key) => {
                const cookie = document.cookie.split(';').find((cookie) => cookie.trim().startsWith(key));
                return cookie?.split("=")[1];
            };

            const updateFetchHeaders = (headers, headerKey, headerValue) => {
                if (headers instanceof Headers) {
                    headers.set(headerKey, headerValue);
                } else if (Array.isArray(headers)) {
                    headers.push([headerKey, headerValue]);
                } else if (headers) {
                    headers[headerKey] = headerValue;
                }
            };
            const csrfToken = getCookieValue(CSRF_TOKEN_COOKIE_KEY);
            if (csrfToken) {
                const { headers = new Headers() } = options || {};
                updateFetchHeaders(headers, CSRF_TOKEN_HEADER_KEY, decodeURIComponent(csrfToken));
                return originalFetch(url, { ...options, headers });
            }

            return originalFetch(url, options);
        };
    </script>

    <style>
        /* ---------------------------------------------------------------
         * Brand tokens. The mascot's palette — gradient ears and the K on
         * its chest — run pink → violet → blue; everything else stays
         * neutral so the reference reads as documentation, not a landing page.
         * --------------------------------------------------------------- */
        :root {
            --k-pink: #ff3d9a;
            --k-violet: #7b5cff;
            --k-blue: #2e6bff;
            --k-gradient: linear-gradient(100deg, var(--k-pink) 0%, var(--k-violet) 52%, var(--k-blue) 100%);
            --k-jam-green: #009b3a;
            --k-jam-gold: #fed100;

            --k-bar-h: 60px;

            --k-bg: #ffffff;
            --k-bg-sunken: #f6f7fb;
            --k-ink: #0d1424;
            --k-ink-muted: #5b6679;
            --k-line: #e3e7f0;
            --k-primary: #5b47f5;
            --k-shadow: 0 1px 2px rgba(13, 20, 36, .06), 0 8px 24px -12px rgba(13, 20, 36, .18);
        }

        html[data-theme="dark"] {
            --k-bg: #0b0f1a;
            --k-bg-sunken: #0f1524;
            --k-ink: #e9edf6;
            --k-ink-muted: #97a2b8;
            --k-line: #212a3d;
            --k-primary: #8f80ff;
            --k-shadow: 0 1px 2px rgba(0, 0, 0, .4), 0 8px 24px -12px rgba(0, 0, 0, .6);
        }

        /* --- Stoplight Elements theming ------------------------------- */
        html,
        html[data-theme="light"] {
            --font-ui: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            --font-prose: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            --font-mono: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;

            --color-canvas-pure: #ffffff;
            --color-canvas: #ffffff;
            --color-canvas-50: #fbfcfe;
            --color-canvas-100: #f6f7fb;
            --color-canvas-200: #eef1f7;
            --color-canvas-300: #e3e7f0;
            --color-canvas-dialog: #ffffff;
            --color-canvas-tooltip: #0d1424;

            --color-text: #0d1424;
            --color-text-heading: #0d1424;
            --color-text-paragraph: #333d52;
            --color-text-muted: #5b6679;
            --color-text-light: #7d879b;

            --color-primary: #5b47f5;
            --color-primary-dark: #4636dd;
            --color-primary-light: #7d6dff;
            --color-primary-tint: rgba(91, 71, 245, .09);
            --color-on-primary: #ffffff;

            --color-border: #e3e7f0;
            --color-border-light: #eef1f7;
            --color-border-dark: #cbd2e0;
            --color-border-input: #d6dce8;
            --color-border-button: #d6dce8;
        }

        html[data-theme="dark"] {
            --color-canvas-pure: #0b0f1a;
            --color-canvas: #0b0f1a;
            --color-canvas-50: #0e1320;
            --color-canvas-100: #131a2a;
            --color-canvas-200: #1a2233;
            --color-canvas-300: #212a3d;
            --color-canvas-dialog: #131a2a;
            --color-canvas-tooltip: #1a2233;

            --color-text: #e9edf6;
            --color-text-heading: #f4f6fb;
            --color-text-paragraph: #c3cbdb;
            --color-text-muted: #97a2b8;
            --color-text-light: #7f8aa1;

            --color-primary: #8f80ff;
            --color-primary-dark: #7d6dff;
            --color-primary-light: #a99dff;
            --color-primary-tint: rgba(143, 128, 255, .14);
            --color-on-primary: #0b0f1a;

            --color-border: #212a3d;
            --color-border-light: #1a2233;
            --color-border-dark: #2c3752;
            --color-border-input: #2c3752;
            --color-border-button: #2c3752;
        }

        /* --- Page shell ------------------------------------------------ */
        html, body {
            margin: 0;
            height: 100%;
        }

        body {
            display: flex;
            flex-direction: column;
            overflow: hidden;
            background: var(--k-bg);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        /* --- Top bar ---------------------------------------------------- */
        .k-bar {
            flex: 0 0 auto;
            height: var(--k-bar-h);
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 0 20px;
            background: var(--k-bg);
            border-bottom: 1px solid var(--k-line);
            position: relative;
            z-index: 20;
        }

        /* The one place the mascot's gradient runs at full strength. */
        .k-bar::after {
            content: '';
            position: absolute;
            left: 0;
            right: 0;
            bottom: -1px;
            height: 2px;
            background: var(--k-gradient);
        }

        .k-brand {
            display: flex;
            align-items: center;
            gap: 11px;
            text-decoration: none;
            color: inherit;
            flex: 0 0 auto;
        }

        .k-mascot {
            height: 40px;
            width: auto;
            display: block;
            filter: drop-shadow(0 3px 8px rgba(123, 92, 255, .3));
            transition: transform .25s cubic-bezier(.34, 1.56, .64, 1);
        }

        .k-brand:hover .k-mascot {
            transform: translateY(-2px) rotate(-3deg);
        }

        .k-wordmark {
            display: flex;
            flex-direction: column;
            line-height: 1.1;
        }

        .k-wordmark b {
            font-size: 16px;
            font-weight: 700;
            letter-spacing: -.022em;
            color: var(--k-ink);
        }

        .k-wordmark span {
            font-size: 10.5px;
            font-weight: 600;
            letter-spacing: .085em;
            text-transform: uppercase;
            color: var(--k-ink-muted);
        }

        .k-tags {
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 1 1 auto;
            min-width: 0;
        }

        .k-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 26px;
            padding: 0 10px;
            border: 1px solid var(--k-line);
            border-radius: 999px;
            background: var(--k-bg-sunken);
            color: var(--k-ink-muted);
            font-size: 11.5px;
            font-weight: 600;
            letter-spacing: .01em;
            white-space: nowrap;
        }

        .k-pill--version {
            font-family: 'JetBrains Mono', monospace;
            font-weight: 500;
            color: var(--k-primary);
            border-color: color-mix(in srgb, var(--k-primary) 30%, transparent);
            background: color-mix(in srgb, var(--k-primary) 8%, transparent);
        }

        /* Gold saltire over green top/bottom and black left/right triangles. */
        .k-pill--flag::before {
            content: '';
            width: 14px;
            height: 10px;
            border-radius: 2px;
            box-shadow: inset 0 0 0 1px rgba(13, 20, 36, .12);
            background:
                linear-gradient(to bottom right, transparent calc(50% - 1px), var(--k-jam-gold) 50%, transparent calc(50% + 1px)),
                linear-gradient(to bottom left, transparent calc(50% - 1px), var(--k-jam-gold) 50%, transparent calc(50% + 1px)),
                conic-gradient(
                    var(--k-jam-green) 0deg 45deg, #101010 45deg 135deg,
                    var(--k-jam-green) 135deg 225deg, #101010 225deg 315deg,
                    var(--k-jam-green) 315deg 360deg
                );
        }

        .k-base {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 28px;
            max-width: 380px;
            padding: 0 10px;
            border: 1px solid var(--k-line);
            border-radius: 8px;
            background: var(--k-bg-sunken);
            color: var(--k-ink);
            font-family: 'JetBrains Mono', monospace;
            font-size: 11.5px;
            cursor: pointer;
            overflow: hidden;
        }

        .k-base:hover {
            border-color: var(--k-primary);
        }

        .k-base code {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .k-base small {
            flex: 0 0 auto;
            font-family: 'Inter', sans-serif;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: var(--k-ink-muted);
        }

        .k-nav {
            display: flex;
            align-items: center;
            gap: 4px;
            flex: 0 0 auto;
        }

        .k-nav a {
            display: inline-flex;
            align-items: center;
            height: 32px;
            padding: 0 11px;
            border-radius: 8px;
            color: var(--k-ink-muted);
            font-size: 13px;
            font-weight: 550;
            text-decoration: none;
            transition: background .15s, color .15s;
        }

        .k-nav a:hover {
            background: var(--k-bg-sunken);
            color: var(--k-ink);
        }

        .k-theme {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            margin-left: 4px;
            border: 1px solid var(--k-line);
            border-radius: 8px;
            background: var(--k-bg);
            color: var(--k-ink-muted);
            cursor: pointer;
        }

        .k-theme:hover {
            color: var(--k-ink);
            border-color: var(--k-primary);
        }

        .k-theme svg {
            width: 15px;
            height: 15px;
        }

        html[data-theme="dark"] .k-theme .k-sun,
        html:not([data-theme="dark"]) .k-theme .k-moon {
            display: none;
        }

        /* --- Docs surface ------------------------------------------------ */
        .k-docs {
            flex: 1 1 auto;
            min-height: 0;
            position: relative;
        }

        elements-api {
            display: block;
            height: 100%;
        }

        /* Sidebar reads as a distinct rail rather than a second white column. */
        .sl-elements-api > div:first-child {
            background: var(--color-canvas-100);
        }

        .sl-elements .sl-text-heading,
        .sl-elements h1,
        .sl-elements h2,
        .sl-elements h3 {
            letter-spacing: -.021em;
        }

        /* Elements ships square corners everywhere; soften them. */
        .sl-elements .sl-code-viewer,
        .sl-elements .sl-code-editor,
        .sl-elements pre {
            border-radius: 10px !important;
        }

        .sl-elements .sl-button {
            border-radius: 8px !important;
            font-weight: 600;
        }

        .sl-elements a:not(.sl-button) {
            text-decoration-thickness: 1px;
            text-underline-offset: 2px;
        }

        /* Overview prose: give the description room to breathe. */
        .sl-markdown-viewer table {
            font-size: 13.5px;
        }

        .sl-markdown-viewer img {
            max-width: 100%;
        }

        /* Stoplight's dark syntax colours regress inside the web component.
         * https://github.com/stoplightio/elements/issues/2188#issuecomment-1485461965 */
        [data-theme="dark"] .token.property { color: rgb(128, 203, 196) !important; }
        [data-theme="dark"] .token.operator { color: rgb(255, 123, 114) !important; }
        [data-theme="dark"] .token.number   { color: rgb(247, 140, 108) !important; }
        [data-theme="dark"] .token.string   { color: rgb(165, 214, 255) !important; }
        [data-theme="dark"] .token.boolean  { color: rgb(121, 192, 255) !important; }
        [data-theme="dark"] .token.punctuation { color: #dbdbdb !important; }

        @media (max-width: 900px) {
            .k-base, .k-pill--flag { display: none; }
        }

        @media (max-width: 640px) {
            .k-bar { gap: 12px; padding: 0 12px; }
            .k-nav a { padding: 0 8px; }
            .k-pill--version { display: none; }
        }
    </style>
</head>
<body>

<header class="k-bar">
    <a class="k-brand" href="{{ url('/') }}" title="Kairi API">
        <img class="k-mascot" src="{{ url('/character.png') }}" alt="Kairi, the Kairi API mascot">
        <span class="k-wordmark">
            <b>Kairi</b>
            <span>API Reference</span>
        </span>
    </a>

    <div class="k-tags">
        <span class="k-pill k-pill--version">v{{ $version }}</span>
        <span class="k-pill k-pill--flag">Jamaica</span>
        <button class="k-base" type="button" id="k-copy-base" data-base="{{ $baseUrl }}"
                title="Copy the base URL">
            <small>Base</small>
            <code>{{ $baseUrl }}</code>
        </button>
    </div>

    <nav class="k-nav">
        <a href="{{ url('/openapi.json') }}">OpenAPI</a>
        <a href="{{ url('/health') }}">Status</a>
        <button class="k-theme" type="button" id="k-theme" aria-label="Toggle colour theme">
            <svg class="k-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round">
                <circle cx="12" cy="12" r="4"/>
                <path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>
            </svg>
            <svg class="k-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>
            </svg>
        </button>
    </nav>
</header>

<main class="k-docs">
    <elements-api
        id="docs"
        @foreach($config->renderer()->all(except: ['theme']) as $key => $value)
            @continue(! $value)
            {{ $key }}="{{ $value === true ? 'true' : ($value === false ? 'false' : $value) }}"
        @endforeach
    />
</main>

<script>
    (async () => {
        const docs = document.getElementById('docs');
        docs.apiDescriptionDocument = @json($spec);
    })();
</script>

<script>
    (() => {
        const html = document.documentElement;
        const configured = @json($theme);
        const stored = localStorage.getItem('kairi-docs-theme');

        const apply = (theme) => {
            html.setAttribute('data-theme', theme);
            document.querySelector('meta[name="color-scheme"]')?.setAttribute('content', theme);
        };

        if (stored) {
            apply(stored);
        } else if (configured === 'system') {
            apply(window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        }

        document.getElementById('k-theme').addEventListener('click', () => {
            const next = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            localStorage.setItem('kairi-docs-theme', next);
            apply(next);
        });

        const copy = document.getElementById('k-copy-base');
        copy?.addEventListener('click', async () => {
            const label = copy.querySelector('small');
            const original = label.textContent;
            try {
                await navigator.clipboard.writeText(copy.dataset.base);
                label.textContent = 'Copied';
            } catch {
                label.textContent = 'Copy failed';
            }
            setTimeout(() => (label.textContent = original), 1400);
        });
    })();
</script>
</body>
</html>
