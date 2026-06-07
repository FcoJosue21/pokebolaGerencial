(function () {
    window.renderPowerChart = function renderPowerChart(canvasId, powerRanking) {
        const canvas = document.getElementById(canvasId);

        if (!canvas || typeof Chart === 'undefined') {
            return null;
        }

        const existing = Chart.getChart(canvas);

        if (existing) {
            existing.destroy();
        }

        const ranking = Array.isArray(powerRanking) ? powerRanking.slice(0, 10) : [];
        const labels = ranking.map((item) => item.display_name || item.name);
        const values = ranking.map((item) => Number(item.power_score || 0));
        const context = canvas.getContext('2d');
        const gradient = context.createLinearGradient(0, 0, 0, canvas.height || 320);
        gradient.addColorStop(0, 'rgba(132, 182, 255, 0.52)');
        gradient.addColorStop(0.55, 'rgba(140, 245, 213, 0.28)');
        gradient.addColorStop(1, 'rgba(255, 209, 102, 0.06)');

        return new Chart(canvas, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Poder base',
                    data: values,
                    fill: true,
                    backgroundColor: gradient,
                    borderColor: '#84b6ff',
                    pointBackgroundColor: '#8cf5d5',
                    pointBorderColor: '#0b1120',
                    pointRadius: 4,
                    pointHoverRadius: 7,
                    tension: 0.36,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false,
                    },
                    tooltip: {
                        callbacks: {
                            label(context) {
                                return ` ${context.dataset.label}: ${Number(context.raw).toFixed(0)}`;
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        ticks: {
                            color: '#d9e4f0',
                            maxRotation: 45,
                            minRotation: 0,
                        },
                        grid: {
                            display: false,
                        },
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(255, 255, 255, 0.08)',
                        },
                        ticks: {
                            color: '#d9e4f0',
                        },
                    },
                },
            },
        });
    };
})();
