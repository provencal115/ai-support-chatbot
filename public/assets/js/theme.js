(function () {
    var storageKey = 'ai-support-theme';
    var root = document.documentElement;
    var saved = null;
    try {
        saved = localStorage.getItem(storageKey);
    } catch (error) {
        saved = null;
    }
    var theme = saved === 'light' || saved === 'dark' ? saved : 'light';

    function apply(next) {
        root.setAttribute('data-theme', next);
        root.setAttribute('data-bs-theme', next);
        var pressed = next === 'dark' ? 'true' : 'false';
        document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
            button.setAttribute('aria-pressed', pressed);
        });
    }

    apply(theme);

    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-theme-toggle]');
        if (!button) {
            return;
        }
        var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        apply(next);
        try {
            localStorage.setItem(storageKey, next);
        } catch (error) {
            /* The theme still changes for this page view. */
        }
        document.dispatchEvent(new CustomEvent('themechange'));
    });
})();
