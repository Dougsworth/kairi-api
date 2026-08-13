{{--
    Brand tokens and the top bar, shared by the generated reference and the
    hand-written endpoint guide so the two pages read as one site.
--}}
<style>
    /* The mascot's palette — gradient ears and the K on its chest — runs
     * pink → violet → blue. Everything else stays neutral so these pages read
     * as documentation, not as a landing page. */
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
        --k-bg-raised: #ffffff;
        --k-ink: #0d1424;
        --k-ink-muted: #5b6679;
        --k-line: #e3e7f0;
        --k-primary: #5b47f5;
        --k-get: #0b7285;
        --k-post: #6d28d9;
        --k-shadow: 0 1px 2px rgba(13, 20, 36, .06), 0 8px 24px -12px rgba(13, 20, 36, .18);
    }

    html[data-theme="dark"] {
        --k-bg: #0b0f1a;
        --k-bg-sunken: #0f1524;
        --k-bg-raised: #131a2a;
        --k-ink: #e9edf6;
        --k-ink-muted: #97a2b8;
        --k-line: #212a3d;
        --k-primary: #8f80ff;
        --k-get: #4dd0e1;
        --k-post: #b39dff;
        --k-shadow: 0 1px 2px rgba(0, 0, 0, .4), 0 8px 24px -12px rgba(0, 0, 0, .6);
    }

    html, body {
        margin: 0;
    }

    body {
        background: var(--k-bg);
        color: var(--k-ink);
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        -webkit-font-smoothing: antialiased;
    }

    /* --- Top bar ------------------------------------------------------- */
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

    .k-nav a[aria-current="page"] {
        background: color-mix(in srgb, var(--k-primary) 10%, transparent);
        color: var(--k-primary);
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

    @media (max-width: 980px) {
        .k-base, .k-pill--flag { display: none; }
    }

    @media (max-width: 640px) {
        .k-bar { gap: 12px; padding: 0 12px; }
        .k-nav a { padding: 0 8px; }
        .k-pill--version { display: none; }
    }
</style>
