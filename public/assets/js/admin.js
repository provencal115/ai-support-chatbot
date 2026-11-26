(function () {
    var shell = document.getElementById('adminShell');
    if (shell) {
        var openButton = document.querySelector('[data-sidebar-open]');
        var scrim = document.querySelector('[data-sidebar-close]');
        function closeNav() {
            shell.classList.remove('nav-open');
            if (scrim) {
                scrim.hidden = true;
            }
        }
        if (openButton) {
            openButton.addEventListener('click', function () {
                shell.classList.add('nav-open');
                if (scrim) {
                    scrim.hidden = false;
                }
            });
        }
        if (scrim) {
            scrim.addEventListener('click', closeNav);
        }
        shell.querySelectorAll('.side-link').forEach(function (link) {
            link.addEventListener('click', closeNav);
        });
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        var message = form.getAttribute('data-confirm');
        if (message && !window.confirm(message)) {
            event.preventDefault();
        }
    });

    var dataElement = document.getElementById('analytics-data');
    if (!dataElement || typeof window.Chart === 'undefined') {
        return;
    }

    var payload = JSON.parse(dataElement.textContent || '{}');
    var charts = [];

    function colour(name, fallback) {
        var value = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
        return value || fallback;
    }

    function renderCharts() {
        charts.forEach(function (chart) {
            chart.destroy();
        });
        charts.length = 0;

        var accent = colour('--accent', '#5d6ef0');
        var muted = colour('--muted', '#5d6b7e');
        var line = colour('--line', 'rgba(20, 32, 51, 0.1)');
        var text = colour('--text', '#172033');
        var good = colour('--good', '#0f8a5f');
        var warn = colour('--warn', '#9a6b12');
        var bad = colour('--bad', '#c43848');

        window.Chart.defaults.color = muted;
        window.Chart.defaults.borderColor = line;
        window.Chart.defaults.font.family = colour('--font', 'Segoe UI, sans-serif');

        var shared = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { labels: { color: text, boxWidth: 10, boxHeight: 10, usePointStyle: true } },
                tooltip: {
                    backgroundColor: colour('--surface', '#fff'),
                    titleColor: text,
                    bodyColor: text,
                    borderColor: line,
                    borderWidth: 1,
                    padding: 10
                }
            },
            scales: {
                x: { ticks: { color: muted, maxRotation: 0 }, grid: { color: line } },
                y: { ticks: { color: muted, precision: 0 }, grid: { color: line }, beginAtZero: true }
            }
        };

        var conversations = document.getElementById('conversationsChart');
        if (conversations) {
            charts.push(new window.Chart(conversations, {
                type: 'line',
                data: {
                    labels: payload.conversationLabels || [],
                    datasets: [{
                        label: 'Conversations',
                        data: payload.conversations || [],
                        borderColor: accent,
                        backgroundColor: accent,
                        tension: 0.25,
                        fill: false,
                        pointRadius: 3,
                        pointHoverRadius: 4,
                        borderWidth: 2
                    }]
                },
                options: Object.assign({}, shared, { plugins: { legend: { display: true, labels: { color: text } } } })
            }));
        }

        var unanswered = document.getElementById('unansweredChart');
        if (unanswered) {
            charts.push(new window.Chart(unanswered, {
                type: 'bar',
                data: {
                    labels: payload.conversationLabels || [],
                    datasets: [{
                        label: 'Unanswered',
                        data: payload.unanswered || [],
                        backgroundColor: warn
                    }]
                },
                options: Object.assign({}, shared, { plugins: { legend: { display: false } } })
            }));
        }

        var questions = document.getElementById('questionsChart');
        if (questions) {
            var rows = payload.questions || [];
            charts.push(new window.Chart(questions, {
                type: 'bar',
                data: {
                    labels: rows.map(function (row) { return row.label; }),
                    datasets: [{
                        label: 'Times asked',
                        data: rows.map(function (row) { return row.count; }),
                        backgroundColor: accent
                    }]
                },
                options: Object.assign({}, shared, {
                    indexAxis: 'y',
                    plugins: { legend: { display: false } }
                })
            }));
        }

        var statuses = document.getElementById('statusChart');
        if (statuses) {
            var statusData = payload.statuses || {};
            charts.push(new window.Chart(statuses, {
                type: 'doughnut',
                data: {
                    labels: ['New', 'In Progress', 'Resolved', 'Closed'],
                    datasets: [{
                        data: [
                            statusData.new || 0,
                            statusData.in_progress || 0,
                            statusData.resolved || 0,
                            statusData.closed || 0
                        ],
                        backgroundColor: [accent, warn, good, muted]
                    }]
                },
                options: Object.assign({}, shared, { scales: { x: { display: false }, y: { display: false } } })
            }));
        }
    }

    renderCharts();
    document.addEventListener('themechange', renderCharts);
})();
