let analyticsPieChart = null;
let analyticsBarChart = null;

document.addEventListener('analytics:updated', (e) => {
    const data = e.detail;
    if (!data) return;

    // Update metric cards
    if (data.metrics) {
        const m = data.metrics;
        const el = (id) => document.getElementById(id);
        if (el('metric-total')) el('metric-total').textContent = m.total;
        if (el('metric-completed')) el('metric-completed').textContent = m.completed;
        if (el('metric-overdue')) el('metric-overdue').textContent = m.overdue;
        if (el('metric-pct')) el('metric-pct').textContent = m.completion_pct + '%';
    }

    // Pie chart
    const pieCtx = document.getElementById('analyticsPieChart');
    if (pieCtx && data.chart) {
        const ctx = pieCtx.getContext('2d');
        if (analyticsPieChart) {
            analyticsPieChart.data.labels = data.chart.labels.map((label, idx) => `${label} – ${data.chart.values[idx]}%`);
            analyticsPieChart.data.datasets[0].data = data.chart.values;
            analyticsPieChart.update();
        } else {
            analyticsPieChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: data.chart.labels.map((label, idx) => `${label} – ${data.chart.values[idx]}%`),
                    datasets: [{
                        backgroundColor: ['#28a745', '#ffc107', '#fd7e14', '#17a2b8', '#dc3545'],
                        data: data.chart.values,
                        borderWidth: 2,
                        borderColor: '#fff',
                    }],
                },
                options: {
                    responsive: true,
                    cutout: '55%',
                    plugins: {
                        legend: { position: 'right', labels: { padding: 12, font: { size: 12 } } },
                    },
                },
            });
        }
    }

    // Bar chart: tasks per employee
    const barCtx = document.getElementById('analyticsBarChart');
    if (barCtx && data.barChart) {
        const bc = data.barChart;
        const bctx = barCtx.getContext('2d');
        if (analyticsBarChart) {
            analyticsBarChart.data.labels = bc.labels;
            analyticsBarChart.data.datasets[0].data = bc.on_time;
            analyticsBarChart.data.datasets[1].data = bc.overdue;
            analyticsBarChart.data.datasets[2].data = bc.open;
            analyticsBarChart.update();
        } else {
            analyticsBarChart = new Chart(bctx, {
                type: 'bar',
                data: {
                    labels: bc.labels,
                    datasets: [
                        { label: 'В срок', data: bc.on_time, backgroundColor: '#28a745' },
                        { label: 'Просрочено', data: bc.overdue, backgroundColor: '#fd7e14' },
                        { label: 'Открытые', data: bc.open, backgroundColor: '#17a2b8' },
                    ],
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'top', labels: { font: { size: 11 } } },
                    },
                    scales: {
                        x: { stacked: true, ticks: { maxRotation: 45, minRotation: 0, font: { size: 10 } } },
                        y: { stacked: true, beginAtZero: true },
                    },
                },
            });
        }
    }
});
