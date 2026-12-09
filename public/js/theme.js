(() => {
    const root = document.documentElement;
    const storageKey = 'resellnom-theme-v2';
    const media = window.matchMedia('(prefers-color-scheme: dark)');

    const readPreference = () => {
        try {
            const saved = localStorage.getItem(storageKey);
            return saved === 'dark' ? 'dark' : 'light';
        } catch (_) {
            return 'light';
        }
    };

    const savePreference = (theme) => {
        try { localStorage.setItem(storageKey, theme); } catch (_) {}
    };

    const paint = (theme) => {
        const selected = theme === 'dark' ? 'dark' : 'light';
        root.dataset.theme = selected;
        root.style.colorScheme = selected;
        const button = document.querySelector('[data-theme-toggle]');
        if (button) {
            const dark = selected === 'dark';
            button.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
            button.setAttribute('title', dark ? 'Switch to light mode' : 'Switch to dark mode');
            button.innerHTML = dark
                ? '<span class="theme-toggle-icon" aria-hidden="true">☀</span><span>Light mode</span>'
                : '<span class="theme-toggle-icon" aria-hidden="true">☾</span><span>Dark mode</span>';
        }
        const meta = document.querySelector('meta[name="theme-color"]');
        if (meta) meta.setAttribute('content', selected === 'dark' ? '#101729' : '#ffffff');
    };

    paint(readPreference());

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-theme-toggle]');
        if (!button) return;
        const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
        savePreference(next);
        paint(next);
    });
})();