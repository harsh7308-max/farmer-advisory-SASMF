// Chart defaults
Chart.defaults.color = '#F8F9FA';
Chart.defaults.font.family = "'Poppins', 'Noto Sans Devanagari', sans-serif";

document.addEventListener('DOMContentLoaded', () => {
    // 1. Market Price Trend Line Chart
    const priceCtx = document.getElementById('priceTrendChart');
    if (priceCtx) {
        new Chart(priceCtx, {
            type: 'line',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Wheat (₹/quintal)',
                    data: [2100, 2150, 2120, 2180, 2200, 2250, 2240],
                    borderColor: '#74C69D',
                    backgroundColor: 'rgba(116, 198, 157, 0.2)',
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#2D6A4F'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false },
                    tooltip: { mode: 'index', intersect: false }
                },
                scales: {
                    y: { grid: { color: 'rgba(255,255,255,0.1)' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // 2. Crop Recommendation Confidence Bar Chart
    const confCtx = document.getElementById('cropConfidenceChart');
    if (confCtx) {
        new Chart(confCtx, {
            type: 'bar',
            data: {
                labels: ['Rice', 'Maize', 'Jute', 'Cotton'],
                datasets: [{
                    label: 'Match %',
                    data: [92, 85, 78, 65],
                    backgroundColor: ['#2D6A4F', '#40916C', '#74C69D', '#F4A261'],
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                indexAxis: 'y',
                plugins: { legend: { display: false } },
                scales: {
                    x: { max: 100, grid: { color: 'rgba(255,255,255,0.1)' } },
                    y: { grid: { display: false } }
                }
            }
        });
    }

    // 3. Soil Nutrient Radar Chart
    const radarCtx = document.getElementById('soilRadarChart');
    if (radarCtx) {
        new Chart(radarCtx, {
            type: 'radar',
            data: {
                labels: ['Nitrogen', 'Phosphorus', 'Potassium', 'pH', 'Moisture', 'Org. Carbon'],
                datasets: [{
                    label: 'Current Field',
                    data: [65, 45, 80, 70, 55, 40],
                    backgroundColor: 'rgba(244, 162, 97, 0.4)',
                    borderColor: '#F4A261',
                    pointBackgroundColor: '#E76F51'
                }, {
                    label: 'Ideal (Rice)',
                    data: [80, 60, 70, 65, 80, 60],
                    backgroundColor: 'rgba(116, 198, 157, 0.4)',
                    borderColor: '#74C69D',
                    pointBackgroundColor: '#2D6A4F'
                }]
            },
            options: {
                responsive: true,
                scales: {
                    r: {
                        angleLines: { color: 'rgba(255,255,255,0.2)' },
                        grid: { color: 'rgba(255,255,255,0.2)' },
                        pointLabels: { color: '#F8F9FA' },
                        ticks: { display: false }
                    }
                }
            }
        });
    }

    // 4. Forum Activity Doughnut Chart
    const forumCtx = document.getElementById('forumDoughnutChart');
    if (forumCtx) {
        new Chart(forumCtx, {
            type: 'doughnut',
            data: {
                labels: ['Crop Care', 'Pest Control', 'Market Prices', 'Govt Schemes'],
                datasets: [{
                    data: [45, 25, 20, 10],
                    backgroundColor: ['#2D6A4F', '#40916C', '#F4A261', '#90E0EF'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                cutout: '70%',
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }
});
