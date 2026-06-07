(function () {
    window.renderRadarChart = function renderRadarChart(canvasId, selectedPokemon, averageStats) {
        const canvas = document.getElementById(canvasId);

        if (!canvas || typeof Chart === 'undefined') {
            return null;
        }

        const existing = Chart.getChart(canvas);

        if (existing) {
            existing.destroy();
        }

        const labels = ['HP', 'Ataque', 'Defensa', 'At. Esp.', 'Def. Esp.', 'Velocidad'];
        const selectedStats = selectedPokemon?.stats || {};
        const selectedValues = [
            Number(selectedStats.hp || 0),
            Number(selectedStats.attack || 0),
            Number(selectedStats.defense || 0),
            Number(selectedStats.special_attack || 0),
            Number(selectedStats.special_defense || 0),
            Number(selectedStats.speed || 0),
        ];
        const averageValues = [
            Number(averageStats?.hp || 0),
            Number(averageStats?.attack || 0),
            Number(averageStats?.defense || 0),
            Number(averageStats?.special_attack || 0),
            Number(averageStats?.special_defense || 0),
            Number(averageStats?.speed || 0),
        ];

        return new Chart(canvas, {
            type: 'radar',
            data: {
                labels: labels,
                datasets: [{
                    label: selectedPokemon ? (selectedPokemon.display_name || selectedPokemon.name) : 'Seleccionado',
                    data: selectedValues,
                    backgroundColor: 'rgba(132, 182, 255, 0.2)',
                    borderColor: '#84b6ff',
                    pointBackgroundColor: '#84b6ff',
                    pointBorderColor: '#0b1120',
                    pointHoverBackgroundColor: '#84b6ff',
                    pointHoverBorderColor: '#0b1120',
                }, {
                    label: 'Promedio del lote',
                    data: averageValues,
                    backgroundColor: 'rgba(140, 245, 213, 0.12)',
                    borderColor: '#8cf5d5',
                    pointBackgroundColor: '#8cf5d5',
                    pointBorderColor: '#0b1120',
                    pointHoverBackgroundColor: '#8cf5d5',
                    pointHoverBorderColor: '#0b1120',
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                elements: {
                    line: {
                        borderWidth: 2,
                    },
                },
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
                scales: {
                    r: {
                        angleLines: {
                            color: 'rgba(255, 255, 255, 0.08)',
                        },
                        grid: {
                            color: 'rgba(255, 255, 255, 0.08)',
                        },
                        pointLabels: {
                            color: '#d9e4f0',
                            font: {
                                size: 11,
                            },
                        },
                        ticks: {
                            color: '#d9e4f0',
                            backdropColor: 'transparent',
                        },
                        suggestedMin: 0,
                        suggestedMax: 255,
                    },
                },
            },
        });
    };
})();
