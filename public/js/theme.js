(() => {
    const root = document.documentElement;
    const key = 'resellnom-theme';
    const allowed = ['light', 'dark', 'system'];

    const systemTheme = () =>
        window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';

    const apply = (preference) => {
        const selected = allowed.includes(preference) ? preference : 'system';
        root.dataset.theme = selected === 'system' ? systemTheme() : selected;
        root.dataset.themePreference = selected;
        localStorage.setItem(key, selected);
    };

    apply(localStorage.getItem(key) || 'system');

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-theme-toggle]');
        if (!button) return;
        const current = root.dataset.themePreference || 'system';
        const next = current === 'dark' ? 'light' : current === 'light' ? 'system' : 'dark';
        apply(next);
        button.setAttribute('aria-label', 'Theme: ' + next + '. Change theme');
    });

    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if ((root.dataset.themePreference || 'system') === 'system') apply('system');
    });
})();
