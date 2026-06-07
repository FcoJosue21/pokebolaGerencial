(function () {
    function getPalette(type) {
        if (typeof window.getTypeColor === 'function') {
            return window.getTypeColor(type);
        }

        return '#84b6ff';
    }

    window.renderTypeDistributionChart = function renderTypeDistributionChart(canvasId, typeCounts) {
        const canvas = document.getElementById(canvasId);

        if (!canvas || typeof Chart === 'undefined') {
            return null;
        }

        const existing = Chart.getChart(canvas);

        if (existing) {
            existing.destroy();
        }

        const entries = Object.entries(typeCounts || {})
            .sort((left, right) => right[1] - left[1])
            .slice(0, 8);

        const labels = entries.map(([type]) => {
            if (typeof window.getTypeDisplayName === 'function') {
                return window.getTypeDisplayName(type);
            }

            return type;
        });

        const values = entries.map(([, count]) => count);
        const colors = entries.map(([type]) => getPalette(type));

        return new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Cantidad',
                    data: values,
                    backgroundColor: colors.map((color) => `${color}d0`),
                    borderColor: colors,
                    borderWidth: 1,
                    hoverOffset: 8,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#d9e4f0',
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 16,
                        },
                    },
                },
            },
        });
    };
})();
