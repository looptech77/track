@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">
                        <i class="bi bi-graph-up me-2"></i>Advanced Analytics Dashboard
                        <small class="text-muted ms-2">Interactive Charts & Reports</small>
                    </h4>
                    <div class="d-flex gap-2">
                        <div class="btn-group" role="group">
                            <a href="{{ route('report.analytics', ['period' => 'week']) }}" 
                               class="btn btn-outline-primary {{ request('period', 'month') === 'week' ? 'active' : '' }}">Week</a>
                            <a href="{{ route('report.analytics', ['period' => 'month']) }}" 
                               class="btn btn-outline-primary {{ request('period', 'month') === 'month' ? 'active' : '' }}">Month</a>
                            <a href="{{ route('report.analytics', ['period' => 'year']) }}" 
                               class="btn btn-outline-primary {{ request('period', 'month') === 'year' ? 'active' : '' }}">Year</a>
                        </div>
                        <button class="btn btn-outline-success" onclick="exportAllCharts()" title="Export All Charts">
                            <i class="bi bi-download me-1"></i>Export
                        </button>
                        <button class="btn btn-outline-info" onclick="showChartHelp()" title="Chart Help">
                            <i class="bi bi-question-circle"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sales Analytics -->
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Sales Trend</h5>
                </div>
                <div class="card-body">
                    <canvas id="salesChart" height="300"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Revenue vs Profit</h5>
                </div>
                <div class="card-body">
                    <canvas id="profitChart" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Inventory Analytics -->
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Inventory by Location</h5>
                </div>
                <div class="card-body">
                    <canvas id="inventoryChart" height="300"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Products by Category</h5>
                </div>
                <div class="card-body">
                    <canvas id="categoryChart" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Stock Movement Analytics -->
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Stock Movement Trends</h5>
                </div>
                <div class="card-body">
                    <canvas id="movementChart" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js with plugins -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-zoom@2.0.1/dist/chartjs-plugin-zoom.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/hammerjs@2.0.8"></script>
<script src="https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Register Chart.js plugins
    Chart.register(ChartZoom);
    
    // Chart.js default configuration with enhanced interactivity
    Chart.defaults.responsive = true;
    Chart.defaults.maintainAspectRatio = false;
    Chart.defaults.plugins.legend.position = 'top';
    Chart.defaults.plugins.tooltip.mode = 'index';
    Chart.defaults.plugins.tooltip.intersect = false;
    Chart.defaults.animation.duration = 1000;
    Chart.defaults.animation.easing = 'easeInOutQuart';
    
    // Enhanced color palette
    const colorPalette = {
        primary: 'rgb(54, 162, 235)',
        secondary: 'rgb(255, 99, 132)',
        success: 'rgb(75, 192, 192)',
        warning: 'rgb(255, 205, 86)',
        info: 'rgb(153, 102, 255)',
        danger: 'rgb(255, 99, 132)',
        light: 'rgb(201, 203, 207)',
        dark: 'rgb(52, 58, 64)'
    };
    
    // Common chart options for interactivity
    const commonOptions = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
            mode: 'index',
            intersect: false,
        },
        plugins: {
            legend: {
                display: true,
                position: 'top',
                labels: {
                    usePointStyle: true,
                    padding: 20
                }
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                titleColor: 'white',
                bodyColor: 'white',
                borderColor: 'rgba(255, 255, 255, 0.1)',
                borderWidth: 1,
                cornerRadius: 8,
                displayColors: true,
                callbacks: {
                    title: function(context) {
                        return context[0].label;
                    },
                    label: function(context) {
                        let label = context.dataset.label || '';
                        if (label) {
                            label += ': ';
                        }
                        if (context.parsed.y !== null) {
                            if (context.dataset.label.includes('$') || context.dataset.label.includes('Revenue') || context.dataset.label.includes('Profit')) {
                                label += '$' + context.parsed.y.toLocaleString();
                            } else {
                                label += context.parsed.y.toLocaleString();
                            }
                        }
                        return label;
                    }
                }
            },
            zoom: {
                zoom: {
                    wheel: {
                        enabled: true,
                    },
                    pinch: {
                        enabled: true
                    },
                    mode: 'x',
                },
                pan: {
                    enabled: true,
                    mode: 'x',
                }
            }
        }
    };

    // Enhanced Sales Chart
    const salesCtx = document.getElementById('salesChart').getContext('2d');
    const salesChart = new Chart(salesCtx, {
        type: 'line',
        data: {
            labels: @json($salesChart['labels']),
            datasets: [{
                label: 'Sales Count',
                data: @json($salesChart['sales']),
                borderColor: colorPalette.success,
                backgroundColor: colorPalette.success.replace('rgb', 'rgba').replace(')', ', 0.1)'),
                borderWidth: 3,
                pointBackgroundColor: colorPalette.success,
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 6,
                pointHoverRadius: 8,
                tension: 0.4,
                fill: true,
                yAxisID: 'y'
            }, {
                label: 'Revenue ($)',
                data: @json($salesChart['revenue']),
                borderColor: colorPalette.secondary,
                backgroundColor: colorPalette.secondary.replace('rgb', 'rgba').replace(')', ', 0.1)'),
                borderWidth: 3,
                pointBackgroundColor: colorPalette.secondary,
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 6,
                pointHoverRadius: 8,
                tension: 0.4,
                fill: true,
                yAxisID: 'y1'
            }]
        },
        options: {
            ...commonOptions,
            scales: {
                x: {
                    display: true,
                    title: {
                        display: true,
                        text: 'Period',
                        font: {
                            size: 14,
                            weight: 'bold'
                        }
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.1)'
                    }
                },
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: 'Sales Count',
                        font: {
                            size: 14,
                            weight: 'bold'
                        }
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.1)'
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: 'Revenue ($)',
                        font: {
                            size: 14,
                            weight: 'bold'
                        }
                    },
                    grid: {
                        drawOnChartArea: false,
                    },
                }
            },
            onHover: (event, activeElements) => {
                event.native.target.style.cursor = activeElements.length > 0 ? 'pointer' : 'default';
            },
            onClick: (event, activeElements) => {
                if (activeElements.length > 0) {
                    const dataIndex = activeElements[0].index;
                    const label = salesChart.data.labels[dataIndex];
                    showDetailModal('Sales Details', `Period: ${label}`, {
                        'Sales Count': salesChart.data.datasets[0].data[dataIndex],
                        'Revenue': '$' + salesChart.data.datasets[1].data[dataIndex].toLocaleString()
                    });
                }
            }
        }
    });

    // Profit Chart
    const profitCtx = document.getElementById('profitChart').getContext('2d');
    new Chart(profitCtx, {
        type: 'bar',
        data: {
            labels: @json($profitChart['labels']),
            datasets: [{
                label: 'Revenue',
                data: @json($profitChart['revenue']),
                backgroundColor: 'rgba(54, 162, 235, 0.8)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }, {
                label: 'Cost',
                data: @json($profitChart['cost']),
                backgroundColor: 'rgba(255, 99, 132, 0.8)',
                borderColor: 'rgba(255, 99, 132, 1)',
                borderWidth: 1
            }, {
                label: 'Profit',
                data: @json($profitChart['profit']),
                backgroundColor: 'rgba(75, 192, 192, 0.8)',
                borderColor: 'rgba(75, 192, 192, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Amount ($)'
                    }
                }
            }
        }
    });

    // Inventory Chart (Doughnut)
    const inventoryCtx = document.getElementById('inventoryChart').getContext('2d');
    new Chart(inventoryCtx, {
        type: 'doughnut',
        data: {
            labels: @json($inventoryChart['labels']),
            datasets: [{
                label: 'Inventory Value',
                data: @json($inventoryChart['values']),
                backgroundColor: [
                    'rgba(255, 99, 132, 0.8)',
                    'rgba(54, 162, 235, 0.8)',
                    'rgba(255, 205, 86, 0.8)',
                    'rgba(75, 192, 192, 0.8)',
                    'rgba(153, 102, 255, 0.8)',
                    'rgba(255, 159, 64, 0.8)'
                ],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'right',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.label + ': $' + context.parsed.toLocaleString();
                        }
                    }
                }
            }
        }
    });

    // Category Chart (Polar Area)
    const categoryCtx = document.getElementById('categoryChart').getContext('2d');
    new Chart(categoryCtx, {
        type: 'polarArea',
        data: {
            labels: @json($categoryChart['labels']),
            datasets: [{
                label: 'Product Count',
                data: @json($categoryChart['counts']),
                backgroundColor: [
                    'rgba(255, 99, 132, 0.6)',
                    'rgba(54, 162, 235, 0.6)',
                    'rgba(255, 205, 86, 0.6)',
                    'rgba(75, 192, 192, 0.6)',
                    'rgba(153, 102, 255, 0.6)',
                    'rgba(255, 159, 64, 0.6)',
                    'rgba(199, 199, 199, 0.6)',
                    'rgba(83, 102, 255, 0.6)'
                ],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'right',
                }
            }
        }
    });

    // Stock Movement Chart
    const movementCtx = document.getElementById('movementChart').getContext('2d');
    new Chart(movementCtx, {
        type: 'line',
        data: {
            labels: @json($movementChart['labels']),
            datasets: [{
                label: 'Stock In',
                data: @json($movementChart['stock_in']),
                borderColor: 'rgb(75, 192, 192)',
                backgroundColor: 'rgba(75, 192, 192, 0.2)',
                tension: 0.1,
                fill: true
            }, {
                label: 'Stock Out',
                data: @json($movementChart['stock_out']),
                borderColor: 'rgb(255, 99, 132)',
                backgroundColor: 'rgba(255, 99, 132, 0.2)',
                tension: 0.1,
                fill: true
            }]
        },
        options: {
            responsive: true,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            scales: {
                x: {
                    display: true,
                    title: {
                        display: true,
                        text: 'Period'
                    }
                },
                y: {
                    display: true,
                    title: {
                        display: true,
                        text: 'Quantity'
                    }
                }
            }
        }
    });

    // Chart interaction functions
    function showDetailModal(title, subtitle, data) {
        const modalHtml = `
            <div class="modal fade" id="chartDetailModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">${title}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <h6 class="text-muted mb-3">${subtitle}</h6>
                            <div class="row">
                                ${Object.entries(data).map(([key, value]) => `
                                    <div class="col-6 mb-2">
                                        <strong>${key}:</strong><br>
                                        <span class="text-primary fs-5">${value}</span>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Remove existing modal
        $('#chartDetailModal').remove();
        
        // Add and show new modal
        $('body').append(modalHtml);
        $('#chartDetailModal').modal('show');
    }

    // Chart control functions
    function resetZoom(chartId) {
        const chart = Chart.getChart(chartId);
        if (chart) {
            chart.resetZoom();
        }
    }

    function toggleDataset(chartId, datasetIndex) {
        const chart = Chart.getChart(chartId);
        if (chart) {
            const meta = chart.getDatasetMeta(datasetIndex);
            meta.hidden = !meta.hidden;
            chart.update();
        }
    }

    // Add chart control buttons
    function addChartControls() {
        const charts = ['salesChart', 'profitChart', 'inventoryChart', 'categoryChart', 'movementChart'];
        
        charts.forEach(chartId => {
            const chartContainer = document.getElementById(chartId).closest('.card');
            const cardHeader = chartContainer.querySelector('.card-header');
            
            if (cardHeader && !cardHeader.querySelector('.chart-controls')) {
                const controlsHtml = `
                    <div class="chart-controls float-end">
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-secondary" onclick="resetZoom('${chartId}')" title="Reset Zoom">
                                <i class="bi bi-zoom-out"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" onclick="downloadChart('${chartId}')" title="Download Chart">
                                <i class="bi bi-download"></i>
                            </button>
                        </div>
                    </div>
                `;
                cardHeader.insertAdjacentHTML('beforeend', controlsHtml);
            }
        });
    }

    function downloadChart(chartId) {
        const chart = Chart.getChart(chartId);
        if (chart) {
            const url = chart.toBase64Image();
            const link = document.createElement('a');
            link.download = `${chartId}-${new Date().toISOString().split('T')[0]}.png`;
            link.href = url;
            link.click();
        }
    }

    // Initialize chart controls
    setTimeout(addChartControls, 1000);

    // Export all charts function
    function exportAllCharts() {
        const charts = ['salesChart', 'profitChart', 'inventoryChart', 'categoryChart', 'movementChart'];
        const zip = new JSZip();
        
        charts.forEach(chartId => {
            const chart = Chart.getChart(chartId);
            if (chart) {
                const canvas = chart.canvas;
                const imgData = canvas.toDataURL('image/png');
                const base64Data = imgData.split(',')[1];
                zip.file(`${chartId}-${new Date().toISOString().split('T')[0]}.png`, base64Data, {base64: true});
            }
        });
        
        zip.generateAsync({type: 'blob'}).then(function(content) {
            const link = document.createElement('a');
            link.href = URL.createObjectURL(content);
            link.download = `analytics-charts-${new Date().toISOString().split('T')[0]}.zip`;
            link.click();
        });
    }

    // Show chart help function
    function showChartHelp() {
        const helpModal = `
            <div class="modal fade" id="chartHelpModal" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                <i class="bi bi-question-circle me-2"></i>Chart Interaction Guide
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="text-primary">Mouse Interactions</h6>
                                    <ul class="list-unstyled">
                                        <li><i class="bi bi-mouse me-2"></i><strong>Click:</strong> View detailed data</li>
                                        <li><i class="bi bi-mouse me-2"></i><strong>Hover:</strong> Show tooltips</li>
                                        <li><i class="bi bi-mouse me-2"></i><strong>Scroll:</strong> Zoom in/out</li>
                                        <li><i class="bi bi-mouse me-2"></i><strong>Drag:</strong> Pan chart</li>
                                    </ul>
                                    
                                    <h6 class="text-primary mt-3">Chart Controls</h6>
                                    <ul class="list-unstyled">
                                        <li><i class="bi bi-zoom-out me-2"></i><strong>Reset Zoom:</strong> Return to original view</li>
                                        <li><i class="bi bi-download me-2"></i><strong>Download:</strong> Save chart as PNG</li>
                                        <li><i class="bi bi-eye me-2"></i><strong>Legend:</strong> Click to toggle datasets</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-primary">Keyboard Shortcuts</h6>
                                    <ul class="list-unstyled">
                                        <li><kbd>Ctrl + R</kbd> - Reset all chart zooms</li>
                                        <li><kbd>Ctrl + E</kbd> - Export all charts</li>
                                        <li><kbd>Ctrl + H</kbd> - Show this help</li>
                                    </ul>
                                    
                                    <h6 class="text-primary mt-3">Chart Types</h6>
                                    <ul class="list-unstyled">
                                        <li><i class="bi bi-graph-up me-2 text-success"></i><strong>Line Charts:</strong> Trends over time</li>
                                        <li><i class="bi bi-bar-chart me-2 text-info"></i><strong>Bar Charts:</strong> Comparisons</li>
                                        <li><i class="bi bi-pie-chart me-2 text-warning"></i><strong>Pie Charts:</strong> Proportions</li>
                                    </ul>
                                    
                                    <div class="alert alert-info mt-3">
                                        <small><i class="bi bi-info-circle me-1"></i>
                                        All charts are interactive and responsive. Data updates automatically based on the selected time period.</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Remove existing modal
        $('#chartHelpModal').remove();
        
        // Add and show new modal
        $('body').append(helpModal);
        $('#chartHelpModal').modal('show');
    }

    // Add keyboard shortcuts for charts
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey) {
            switch(e.key) {
                case 'r':
                    e.preventDefault();
                    // Reset all chart zooms
                    ['salesChart', 'profitChart', 'inventoryChart', 'categoryChart', 'movementChart'].forEach(resetZoom);
                    break;
                case 'e':
                    e.preventDefault();
                    exportAllCharts();
                    break;
                case 'h':
                    e.preventDefault();
                    showChartHelp();
                    break;
            }
        }
    });
});
</script>
@endsection