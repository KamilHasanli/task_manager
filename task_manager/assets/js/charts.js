document.addEventListener('DOMContentLoaded', () => {
    const payload = window.TASK_ANALYTICS_DATA;
    if (!payload || typeof Chart === 'undefined') {
        return;
    }

    const createBarChart = (canvasId, datasetLabel, chartData) => {
        const ctx = document.getElementById(canvasId);
        if (!ctx) {
            return;
        }

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: chartData.labels || [],
                datasets: [{
                    label: datasetLabel,
                    data: chartData.values || [],
                    borderWidth: 1,
                }],
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                        },
                    },
                },
            },
        });
    };

    createBarChart('statusChart', 'Tasks', payload.status);
    createBarChart('priorityChart', 'Tasks', payload.priority);
    createBarChart('categoryChart', 'Tasks', payload.category);
});
