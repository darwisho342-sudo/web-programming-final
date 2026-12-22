(() => {
    const key = 'course-commons-theme';
    const systemTheme = window.matchMedia('(prefers-color-scheme: dark)');
    let preference = 'system';
    let toggle;

    /* Apply the chosen theme and update the switch state. */
    function applyTheme() {
        const theme = preference === 'system' ? (systemTheme.matches ? 'dark' : 'light') : preference;
        document.documentElement.dataset.theme = theme;
        toggle?.setAttribute('aria-checked', String(theme === 'dark'));
    }

    /* Read the saved theme preference when browser storage is available. */
    try {
        const stored = localStorage.getItem(key);
        if (stored === 'dark' || stored === 'light') {
            preference = stored;
        }
    } catch {
        // The site can still follow the system theme when storage is unavailable.
    }

    /* Apply the initial theme and respond to system theme changes. */
    applyTheme();
    systemTheme.addEventListener('change', applyTheme);
    document.addEventListener('DOMContentLoaded', () => {
        toggle = document.querySelector('.theme-toggle');
        applyTheme();
        toggle.hidden = false;
        toggle.addEventListener('click', () => {
            preference = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
            applyTheme();
            try {
                localStorage.setItem(key, preference);
            } catch {
                // A browser that blocks storage can still change this page's theme.
            }
        });
    });
})();
