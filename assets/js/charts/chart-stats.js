(function () {
    window.renderAverageStatsChart = function renderAverageStatsChart(canvasId, averageStats) {
        const canvas = document.getElementById(canvasId);

        if (!canvas || typeof Chart === 'undefined') {
            return null;
        }

        const existing = Chart.getChart(canvas);

        if (existing) {
            existing.destroy();
        }

        const labels = ['HP', 'Ataque', 'Defensa', 'At. Esp.', 'Def. Esp.', 'Velocidad'];
        const values = [
            Number(averageStats?.hp || 0),
            Number(averageStats?.attack || 0),
            Number(averageStats?.defense || 0),
            Number(averageStats?.special_attack || 0),
            Number(averageStats?.special_defense || 0),
            Number(averageStats?.speed || 0),
        ];
        const colors = [
            '#84b6ff',
            '#ffd166',
            '#8cf5d5',
            '#ff9f43',
            '#ff7a7a',
            '#69e1a9',
        ];

        return new Chart(canvas, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Promedio base',
                    data: values,
                    backgroundColor: colors.map((color) => `${color}cc`),
                    borderColor: colors,
                    borderWidth: 1,
                    borderRadius: 14,
                    borderSkipped: false,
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
                                return ` ${context.dataset.label}: ${Number(context.raw).toFixed(2)}`;
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        grid: {
                            display: false,
                        },
                        ticks: {
                            color: '#d9e4f0',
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
