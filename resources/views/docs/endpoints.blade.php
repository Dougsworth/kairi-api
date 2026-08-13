@php
    $total = $groups->sum(fn ($group) => $group['endpoints']->count());
@endphp
<!doctype html>
<html lang="en" data-theme="{{ $theme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>Endpoints — Kairi API</title>
    <meta name="description"
          content="Every Kairi API endpoint, ordered by how much use it gets rather than alphabetically.">

    <link rel="icon" type="image/png" href="{{ url('/character.png') }}">
    <link rel="apple-touch-icon" href="{{ url('/character.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap">

    @include('docs.partials.chrome')

    <style>
        body {
            line-height: 1.5;
        }

        .k-wrap {
            max-width: 1080px;
            margin: 0 auto;
            padding: 0 24px;
        }

        /* --- Hero --------------------------------------------------------- */
        .k-hero {
            position: relative;
            overflow: hidden;
            border-bottom: 1px solid var(--k-line);
            background:
                radial-gradient(60% 120% at 82% 0%, color-mix(in srgb, var(--k-violet) 12%, transparent) 0%, transparent 70%),
                radial-gradient(50% 100% at 8% 100%, color-mix(in srgb, var(--k-blue) 9%, transparent) 0%, transparent 70%),
                var(--k-bg-sunken);
        }

        .k-hero .k-wrap {
            display: flex;
            align-items: center;
            gap: 40px;
            padding-top: 44px;
            padding-bottom: 44px;
        }

        .k-hero-copy {
            flex: 1 1 auto;
            min-width: 0;
        }

        .k-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 14px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: var(--k-primary);
        }

        .k-eyebrow::before {
            content: '';
            width: 22px;
            height: 2px;
            border-radius: 2px;
            background: var(--k-gradient);
        }

        .k-hero h1 {
            margin: 0 0 12px;
            font-size: clamp(30px, 4.4vw, 42px);
            font-weight: 700;
            letter-spacing: -.032em;
            line-height: 1.1;
        }

        .k-lede {
            margin: 0;
            max-width: 60ch;
            font-size: 16px;
            color: var(--k-ink-muted);
        }

        .k-hero-art {
            flex: 0 0 auto;
            width: 132px;
            filter: drop-shadow(0 18px 34px rgba(123, 92, 255, .32));
        }

        /* --- Quickstart --------------------------------------------------- */
        .k-quick {
            margin-top: 26px;
            border: 1px solid var(--k-line);
            border-radius: 12px;
            background: var(--k-bg-raised);
            box-shadow: var(--k-shadow);
            overflow: hidden;
        }

        .k-quick-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 9px 14px;
            border-bottom: 1px solid var(--k-line);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .085em;
            text-transform: uppercase;
            color: var(--k-ink-muted);
        }

        .k-copy {
            border: 1px solid var(--k-line);
            border-radius: 7px;
            padding: 3px 9px;
            background: var(--k-bg-sunken);
            color: var(--k-ink-muted);
            font: inherit;
            font-size: 10.5px;
            cursor: pointer;
        }

        .k-copy:hover {
            color: var(--k-primary);
            border-color: var(--k-primary);
        }

        .k-quick pre {
            margin: 0;
            padding: 14px;
            overflow-x: auto;
            font-family: 'JetBrains Mono', ui-monospace, Menlo, monospace;
            font-size: 12.5px;
            line-height: 1.75;
            color: var(--k-ink);
        }

        .k-quick .k-flag-tok { color: var(--k-post); }
        .k-quick .k-str { color: var(--k-get); }

        /* --- Sticky filter bar -------------------------------------------- */
        .k-subnav {
            position: sticky;
            top: 0;
            z-index: 10;
            border-bottom: 1px solid var(--k-line);
            background: color-mix(in srgb, var(--k-bg) 88%, transparent);
            backdrop-filter: blur(10px);
        }

        .k-subnav .k-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
            padding-top: 11px;
            padding-bottom: 11px;
        }

        .k-chips {
            display: flex;
            gap: 6px;
            flex: 1 1 auto;
            min-width: 0;
            overflow-x: auto;
            scrollbar-width: none;
        }

        .k-chips::-webkit-scrollbar { display: none; }

        .k-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 11px;
            border: 1px solid var(--k-line);
            border-radius: 999px;
            background: var(--k-bg);
            color: var(--k-ink-muted);
            font-size: 12.5px;
            font-weight: 550;
            text-decoration: none;
            white-space: nowrap;
            transition: color .15s, border-color .15s;
        }

        .k-chip:hover {
            color: var(--k-primary);
            border-color: var(--k-primary);
        }

        .k-chip b {
            font-family: 'JetBrains Mono', monospace;
            font-size: 10.5px;
            font-weight: 500;
            color: var(--k-ink-muted);
            opacity: .75;
        }

        .k-search {
            flex: 0 0 auto;
            width: 230px;
            height: 32px;
            padding: 0 12px;
            border: 1px solid var(--k-line);
            border-radius: 8px;
            background: var(--k-bg-sunken);
            color: var(--k-ink);
            font: inherit;
            font-size: 13px;
        }

        .k-search::placeholder { color: var(--k-ink-muted); }

        .k-search:focus {
            outline: none;
            border-color: var(--k-primary);
            background: var(--k-bg);
        }

        /* --- Sections ------------------------------------------------------ */
        .k-section {
            padding-top: 40px;
        }

        .k-section:last-of-type {
            padding-bottom: 56px;
        }

        .k-section-head {
            margin-bottom: 16px;
        }

        .k-section-head h2 {
            margin: 0 0 5px;
            font-size: 19px;
            font-weight: 700;
            letter-spacing: -.02em;
            scroll-margin-top: 76px;
        }

        .k-section-head p {
            margin: 0;
            max-width: 72ch;
            font-size: 13.5px;
            color: var(--k-ink-muted);
        }

        .k-rows {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .k-row {
            display: grid;
            grid-template-columns: auto 62px 1fr auto;
            align-items: start;
            gap: 14px;
            padding: 14px 16px;
            border: 1px solid var(--k-line);
            border-radius: 12px;
            background: var(--k-bg-raised);
            color: inherit;
            text-decoration: none;
            transition: border-color .15s, box-shadow .15s, transform .15s;
        }

        .k-row:hover {
            border-color: color-mix(in srgb, var(--k-primary) 45%, var(--k-line));
            box-shadow: var(--k-shadow);
            transform: translateY(-1px);
        }

        .k-step {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 22px;
            height: 22px;
            margin-top: 1px;
            border-radius: 50%;
            background: var(--k-gradient);
            color: #fff;
            font-size: 11px;
            font-weight: 700;
        }

        .k-method {
            margin-top: 2px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            font-weight: 500;
            letter-spacing: .04em;
            text-align: right;
        }

        .k-method[data-method="GET"] { color: var(--k-get); }
        .k-method[data-method="POST"] { color: var(--k-post); }

        .k-row-main { min-width: 0; }

        .k-path {
            font-family: 'JetBrains Mono', monospace;
            font-size: 13.5px;
            font-weight: 500;
            color: var(--k-ink);
            word-break: break-all;
        }

        .k-title {
            margin-left: 9px;
            font-size: 13px;
            font-weight: 600;
            color: var(--k-ink-muted);
        }

        .k-blurb {
            margin: 4px 0 0;
            max-width: 78ch;
            font-size: 13px;
            color: var(--k-ink-muted);
        }

        .k-meta {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 1px;
        }

        .k-badge {
            display: inline-flex;
            align-items: center;
            height: 21px;
            padding: 0 8px;
            border: 1px solid var(--k-line);
            border-radius: 6px;
            background: var(--k-bg-sunken);
            font-size: 10.5px;
            font-weight: 650;
            letter-spacing: .02em;
            white-space: nowrap;
            color: var(--k-ink-muted);
        }

        .k-badge--token {
            color: var(--k-primary);
            border-color: color-mix(in srgb, var(--k-primary) 32%, transparent);
            background: color-mix(in srgb, var(--k-primary) 9%, transparent);
        }

        .k-badge--public {
            color: var(--k-jam-green);
            border-color: color-mix(in srgb, var(--k-jam-green) 32%, transparent);
            background: color-mix(in srgb, var(--k-jam-green) 9%, transparent);
        }

        .k-badge--cost {
            color: #b45309;
            border-color: rgba(180, 83, 9, .3);
            background: rgba(180, 83, 9, .08);
        }

        html[data-theme="dark"] .k-badge--cost {
            color: #fbbf24;
            border-color: rgba(251, 191, 36, .28);
            background: rgba(251, 191, 36, .1);
        }

        .k-empty {
            display: none;
            padding: 56px 0;
            text-align: center;
            color: var(--k-ink-muted);
            font-size: 14px;
        }

        /* --- Footer --------------------------------------------------------- */
        .k-foot {
            border-top: 1px solid var(--k-line);
            background: var(--k-bg-sunken);
        }

        .k-foot .k-wrap {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding-top: 20px;
            padding-bottom: 20px;
            font-size: 12.5px;
            color: var(--k-ink-muted);
        }

        .k-foot a {
            color: var(--k-primary);
            text-decoration: none;
        }

        .k-foot a:hover { text-decoration: underline; }

        @media (max-width: 760px) {
            .k-hero-art { display: none; }
            .k-row { grid-template-columns: auto 1fr; }
            .k-method { text-align: left; }
            .k-meta { grid-column: 1 / -1; }
            .k-search { width: 150px; }
        }
    </style>
</head>
<body>

@include('docs.partials.bar', ['active' => 'endpoints', 'version' => $version, 'baseUrl' => $baseUrl])

<section class="k-hero">
    <div class="k-wrap">
        <div class="k-hero-copy">
            <div class="k-eyebrow">{{ $total }} endpoints</div>
            <h1>Every endpoint, in the order you'll need them</h1>
            <p class="k-lede">
                The generated reference lists these alphabetically because it has to. This page
                doesn't: it starts with the five calls that turn a saved reel into a booked trip,
                then works outward. Every row links to its full schema.
            </p>

            <div class="k-quick">
                <div class="k-quick-head">
                    <span>Quickstart</span>
                    <button class="k-copy" type="button" id="k-copy-curl">Copy</button>
                </div>
<pre id="k-curl">curl -X POST <span class="k-str">{{ $baseUrl }}/v1/plan</span> \
  -H <span class="k-flag-tok">"Authorization: Bearer $KAIRI_TOKEN"</span> \
  -H <span class="k-flag-tok">"Content-Type: application/json"</span> \
  -d <span class="k-str">'{"interests":["waterfalls","jerk","reggae"]}'</span></pre>
            </div>
        </div>

        <img class="k-hero-art" src="{{ url('/character.png') }}"
             alt="Kairi, the Kairi API mascot, holding a Jamaican flag">
    </div>
</section>

<nav class="k-subnav">
    <div class="k-wrap">
        <div class="k-chips">
            @foreach($groups as $group)
                <a class="k-chip" href="#{{ $group['key'] }}">
                    {{ $group['title'] }} <b>{{ $group['endpoints']->count() }}</b>
                </a>
            @endforeach
        </div>
        <input class="k-search" type="search" id="k-search" placeholder="Filter endpoints…"
               aria-label="Filter endpoints">
    </div>
</nav>

<div class="k-wrap">
    @foreach($groups as $group)
        <section class="k-section" data-section>
            <div class="k-section-head">
                <h2 id="{{ $group['key'] }}">{{ $group['title'] }}</h2>
                <p>{{ $group['blurb'] }}</p>
            </div>

            <div class="k-rows">
                @foreach($group['endpoints'] as $i => $endpoint)
                    <a class="k-row" data-row
                       data-text="{{ Str::lower($endpoint['method'].' '.$endpoint['path'].' '.$endpoint['title'].' '.$endpoint['blurb']) }}"
                       href="{{ $endpoint['operationId']
                            ? url('/docs').'#/operations/'.$endpoint['operationId']
                            : url('/docs') }}">

                        @if($group['numbered'] ?? false)
                            <span class="k-step">{{ $i + 1 }}</span>
                        @else
                            <span></span>
                        @endif

                        <span class="k-method" data-method="{{ $endpoint['method'] }}">{{ $endpoint['method'] }}</span>

                        <span class="k-row-main">
                            <span class="k-path">{{ $endpoint['path'] }}</span>
                            <span class="k-title">{{ $endpoint['title'] }}</span>
                            @if($endpoint['blurb'])
                                <p class="k-blurb">{{ $endpoint['blurb'] }}</p>
                            @endif
                        </span>

                        <span class="k-meta">
                            @isset($endpoint['costs'])
                                <span class="k-badge k-badge--cost"
                                      title="Each call spends money with {{ $endpoint['costs'] }}">{{ $endpoint['costs'] }}</span>
                            @endisset
                            @if($endpoint['rateLimit'])
                                <span class="k-badge" title="Requests per minute, per IP">{{ $endpoint['rateLimit'] }}/min</span>
                            @endif
                            <span class="k-badge {{ $endpoint['authenticated'] ? 'k-badge--token' : 'k-badge--public' }}">
                                {{ $endpoint['authenticated'] ? 'Token' : 'Public' }}
                            </span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach

    <p class="k-empty" id="k-empty">Nothing matches that. Try a path, a method, or a word from a description.</p>
</div>

<footer class="k-foot">
    <div class="k-wrap">
        <span>Generated from the routes themselves — this page cannot list an endpoint the API doesn't serve.</span>
        <span>
            <a href="{{ url('/docs') }}">Full reference</a> ·
            <a href="{{ url('/openapi.json') }}">OpenAPI</a>
        </span>
    </div>
</footer>

@include('docs.partials.scripts', ['theme' => $theme])

<script>
    (() => {
        const search = document.getElementById('k-search');
        const empty = document.getElementById('k-empty');
        const rows = [...document.querySelectorAll('[data-row]')];
        const sections = [...document.querySelectorAll('[data-section]')];

        search.addEventListener('input', () => {
            const term = search.value.trim().toLowerCase();
            let hits = 0;

            rows.forEach((row) => {
                const match = !term || row.dataset.text.includes(term);
                row.style.display = match ? '' : 'none';
                if (match) hits++;
            });

            // Hide a section header once every row under it is filtered out.
            sections.forEach((section) => {
                const visible = [...section.querySelectorAll('[data-row]')]
                    .some((row) => row.style.display !== 'none');
                section.style.display = visible ? '' : 'none';
            });

            empty.style.display = hits ? 'none' : 'block';
        });

        const curl = document.getElementById('k-curl');
        const copyCurl = document.getElementById('k-copy-curl');
        copyCurl.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(curl.innerText);
                copyCurl.textContent = 'Copied';
            } catch {
                copyCurl.textContent = 'Copy failed';
            }
            setTimeout(() => (copyCurl.textContent = 'Copy'), 1400);
        });
    })();
</script>
</body>
</html>
