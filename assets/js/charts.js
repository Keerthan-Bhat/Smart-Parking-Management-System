// ParkFlow AI - Charts Visualizations Initializer

document.addEventListener('DOMContentLoaded', function() {
    // Check if chart data is seeded
    if (!window.chartData) return;

    const data = window.chartData;
    
    // Style variables matching CSS theme
    const colorPrimary = '#0ea5e9';
    const colorSuccess = '#10b981';
    const colorDanger = '#ef4444';
    const fontColor = '#9ca3af';
    const gridColor = '#262e43';
    
    // Global options overrides
    Chart.defaults.color = fontColor;
    Chart.defaults.font.family = "'Outfit', sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.scale.grid.color = gridColor;

    // 1. Daily Revenue Chart (Line Chart)
    const ctxDaily = document.getElementById('dailyRevenueChart');
    if (ctxDaily) {
        // Create gradient
        const gradient = ctxDaily.getContext('2d').createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, 'rgba(14, 165, 233, 0.4)');
        gradient.addColorStop(1, 'rgba(14, 165, 233, 0.0)');

        new Chart(ctxDaily, {
            type: 'line',
            data: {
                labels: data.daily.labels.length > 0 ? data.daily.labels : ['No Data'],
                datasets: [{
                    label: 'Revenue ($)',
                    data: data.daily.values.length > 0 ? data.daily.values : [0],
                    borderColor: colorPrimary,
                    borderWidth: 3,
                    pointBackgroundColor: colorPrimary,
                    pointHoverRadius: 6,
                    tension: 0.35,
                    fill: true,
                    backgroundColor: gradient
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) { return '$' + value; }
                        }
                    }
                }
            }
        });
    }

    // 2. Monthly Revenue Chart (Bar Chart)
    const ctxMonthly = document.getElementById('monthlyRevenueChart');
    if (ctxMonthly) {
        new Chart(ctxMonthly, {
            type: 'bar',
            data: {
                labels: data.monthly.labels.length > 0 ? data.monthly.labels : ['No Data'],
                datasets: [{
                    label: 'Revenue ($)',
                    data: data.monthly.values.length > 0 ? data.monthly.values : [0],
                    backgroundColor: 'rgba(16, 185, 129, 0.35)',
                    borderColor: colorSuccess,
                    borderWidth: 1.5,
                    borderRadius: 6,
                    hoverBackgroundColor: colorSuccess
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) { return '$' + value; }
                        }
                    }
                }
            }
        });
    }

    // 3. Peak Occupancy Distribution (Bar Chart representation for visual heatmap)
    const ctxPeak = document.getElementById('peakHoursChart');
    if (ctxPeak) {
        // Generate dataset-specific coloring: Red for peak (>75%), Yellow for medium, Green for low
        const backgroundColors = data.hourly.values.map(val => {
            if (val >= 70) return 'rgba(239, 68, 68, 0.4)';  // High Peak
            if (val >= 40) return 'rgba(245, 158, 11, 0.35)'; // Medium
            return 'rgba(16, 185, 129, 0.25)';               // Low
        });
        
        const borderColors = data.hourly.values.map(val => {
            if (val >= 70) return colorDanger;
            if (val >= 40) return '#f59e0b';
            return colorSuccess;
        });

        new Chart(ctxPeak, {
            type: 'bar',
            data: {
                labels: data.hourly.labels,
                datasets: [{
                    label: 'Relative Occupancy (%)',
                    data: data.hourly.values,
                    backgroundColor: backgroundColors,
                    borderColor: borderColors,
                    borderWidth: 1.5,
                    borderRadius: 4,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `Avg Occupancy: ${context.raw}%`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            callback: function(value) { return value + '%'; }
                        }
                    }
                }
            }
        });
    }
});
