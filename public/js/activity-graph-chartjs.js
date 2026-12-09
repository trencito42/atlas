/**
 * Activity Graph for displaying 24-hour player activity using Chart.js
 */

function createActivityGraph(elementId, activityData = null) {
    // Get the element to render the chart
    const element = document.getElementById(elementId);
    if (!element) {
        console.error(`Element with ID ${elementId} not found`);
        return;
    }

    // Set dimensions explicitly 
    element.style.height = '200px';
    element.style.minHeight = '200px';
    element.style.width = '100%';
    element.style.display = 'block';
    element.style.position = 'relative';

    // Default demo data if no real data is provided
    const data = activityData || generateDemoActivityData();
    
    // Create canvas element for Chart.js
    const canvas = document.createElement('canvas');
    element.innerHTML = ''; // Clear previous content
    element.appendChild(canvas);
    
    // Extract hours and player counts for Chart.js format
    const hours = data.map(d => d.hour + ':00');
    const players = data.map(d => d.players);
    
    // Check if Chart.js is loaded
    if (typeof Chart === 'undefined') {
        // Load Chart.js dynamically
        const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js';
        script.onload = function() {
            // After Chart.js loads, render the chart
            renderChart(canvas, hours, players);
        };
        document.head.appendChild(script);
    } else {
        // Chart.js already loaded, render immediately
        renderChart(canvas, hours, players);
    }
}

/**
 * Render the chart using Chart.js
 */
function renderChart(canvas, hours, players) {
    const ctx = canvas.getContext('2d');
    
    // Create gradient for area fill
    const gradient = ctx.createLinearGradient(0, 0, 0, 200);
    gradient.addColorStop(0, 'rgba(16, 185, 129, 0.6)'); // emerald with opacity
    gradient.addColorStop(1, 'rgba(16, 185, 129, 0.05)'); // emerald almost transparent

    // Create chart with Chart.js
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: hours,
            datasets: [{
                label: 'Players',
                data: players,
                borderColor: '#10b981', // emerald-500
                backgroundColor: gradient,
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#10b981',
                pointBorderColor: '#10b981',
                pointRadius: 3,
                pointHoverRadius: 5,
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                intersect: false,
                mode: 'index',
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(16, 17, 27, 0.8)', // dark bg with opacity
                    titleColor: '#fff',
                    bodyColor: '#e2e8f0',
                    borderColor: 'rgba(16, 185, 129, 0.3)',
                    borderWidth: 1,
                    padding: 10,
                    displayColors: false,
                    callbacks: {
                        title: function(tooltipItems) {
                            return `${tooltipItems[0].label} Hours`;
                        },
                        label: function(context) {
                            return `${context.raw} Players`;
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        color: '#94a3b8', // slate-400
                        maxRotation: 0,
                        autoSkip: true,
                        maxTicksLimit: 12, // Show fewer ticks on mobile
                        callback: function(value, index) {
                            // Show only every 2nd or 3rd hour depending on width
                            return index % 3 === 0 ? this.getLabelForValue(value) : '';
                        }
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(148, 163, 184, 0.1)', // very subtle grid
                    },
                    ticks: {
                        color: '#94a3b8', // slate-400
                        precision: 0,
                        stepSize: 5
                    }
                }
            }
        }
    });
}

/**
 * Generate demo activity data for 24 hours
 */
function generateDemoActivityData() {
    const data = [];
    
    // Generate data for 24 hours (0-23)
    for (let hour = 0; hour < 24; hour++) {
        // Create a pattern that peaks in the evening
        let playerCount = 0;
        
        if (hour >= 6 && hour < 12) {
            // Morning: gradually increasing
            playerCount = Math.floor(2 + (hour - 6) * 2);
        } else if (hour >= 12 && hour < 18) {
            // Afternoon: medium activity
            playerCount = Math.floor(10 + Math.sin((hour - 12) * 0.5) * 5);
        } else if (hour >= 18 && hour < 23) {
            // Evening: peak activity
            playerCount = Math.floor(15 + Math.sin((hour - 18) * 0.8) * 7);
        } else {
            // Late night/early morning: low activity
            playerCount = Math.floor(Math.random() * 3);
        }
        
        // Add some randomness
        playerCount = Math.max(0, Math.floor(playerCount + (Math.random() * 4 - 2)));
        
        data.push({
            hour: hour,
            players: playerCount
        });
    }
    
    return data;
}

// Export the function for use in other files
window.createActivityGraph = createActivityGraph;