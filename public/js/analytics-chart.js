let analyticsPieChart = null;

document.addEventListener('analytics:updated', (e) => {
    const data = e.detail;
    if (!data) return;

    const ctx = document.getElementById('analyticsPieChart').getContext('2d');
    if (analyticsPieChart) {
        analyticsPieChart.data.labels = data.labels;
        analyticsPieChart.data.datasets[0].data = data.values;
        analyticsPieChart.update();
        return;
    }

    analyticsPieChart = new Chart(ctx, {
        type: 'pie',
        data: {
            labels: data.labels.map((label, idx) => `${label} – ${data.values[idx]}%`),
            datasets: [{
                backgroundColor: [
                    '#28a745', // green
                    '#ffc107', // amber
                    '#fd7e14', // orange
                    '#17a2b8', // blue
                    '#dc3545', // red
                ],
                data: data.values,
            }],
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'right' } },
        },
    });
});
