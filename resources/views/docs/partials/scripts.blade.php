{{--
    Theme toggle and the copy-the-base-URL button, shared by both docs pages.

    @param string $theme  the configured default: 'light', 'dark' or 'system'
--}}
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

        document.getElementById('k-theme')?.addEventListener('click', () => {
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
