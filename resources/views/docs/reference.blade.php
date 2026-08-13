@php
    /**
     * Kairi's skin over Scramble's Stoplight Elements renderer.
     *
     * Elements is a web component we cannot template, so branding happens in
     * two places: the chrome around it (the shared top bar) and the CSS custom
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

    @include('docs.partials.chrome')

    <style>
        /* --- Page shell: the component owns the scrolling, not the page. --- */
        html, body {
            height: 100%;
        }

        body {
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .k-docs {
            flex: 1 1 auto;
            min-height: 0;
            position: relative;
        }

        elements-api {
            display: block;
            height: 100%;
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
    </style>
</head>
<body>

@include('docs.partials.bar', ['active' => 'reference', 'version' => $version, 'baseUrl' => $baseUrl])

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

@include('docs.partials.scripts', ['theme' => $theme])
</body>
</html>
