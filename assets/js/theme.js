(function () {
    var root = document.documentElement;

    function currentTheme() {
        return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    }

    // Keeps the Chart.js charts readable in both modes
    function applyChartTheme(theme) {
        if (!window.Chart) return;
        var dark = theme === 'dark';
        Chart.defaults.color = dark ? '#cbd5e1' : '#334155';
        Chart.defaults.borderColor = dark ? '#26385a' : '#e2e8f0';
        Object.values(Chart.instances).forEach(function (chart) {
            chart.update();
        });
    }

    function renderButton(button, theme) {
        var dark = theme === 'dark';
        var label = dark ? 'Switch to light mode' : 'Switch to dark mode';
        button.textContent = dark ? '\u2600' : '\u263E';   // sun or moon
        button.setAttribute('aria-label', label);
        button.title = label;
    }

    function setTheme(theme) {
        root.setAttribute('data-theme', theme);
        root.setAttribute('data-bs-theme', theme);
        localStorage.setItem('theme', theme);

        var button = document.getElementById('theme-toggle');
        if (button) renderButton(button, theme);
        applyChartTheme(theme);
    }

    document.addEventListener('DOMContentLoaded', function () {
        var button = document.getElementById('theme-toggle');

        // Pages without a navbar get a floating button
        if (!button) {
            button = document.createElement('button');
            button.id = 'theme-toggle';
            button.type = 'button';
            button.className = 'theme-toggle theme-toggle-float';
            document.body.appendChild(button);
        }

        button.addEventListener('click', function () {
            setTheme(currentTheme() === 'dark' ? 'light' : 'dark');
        });

        renderButton(button, currentTheme());
        applyChartTheme(currentTheme());
    });
})();