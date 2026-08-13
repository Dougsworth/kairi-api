{{--
    @param string $active   'reference' or 'endpoints'
    @param string $version
    @param string $baseUrl
--}}
<header class="k-bar">
    <a class="k-brand" href="{{ url('/docs') }}" title="Kairi API reference">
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
        <a href="{{ url('/docs/endpoints') }}"
           @if($active === 'endpoints') aria-current="page" @endif>Endpoints</a>
        <a href="{{ url('/docs') }}"
           @if($active === 'reference') aria-current="page" @endif>Reference</a>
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
