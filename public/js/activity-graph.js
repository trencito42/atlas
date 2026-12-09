/**
 * Activity Graph for displaying 24-hour player activity
 */
function createActivityGraph(elementId, activityData = null) {
    // Define the function to render the graph
    function renderGraph() {
        // Get the element to render the chart
        const element = document.getElementById(elementId);
        if (!element) {
            console.error(`Element with ID ${elementId} not found`);
            return;
        }
        
        // Clear previous content
        element.innerHTML = '';
        
        // Force element dimensions - critical fix
        element.style.height = '200px';
        element.style.minHeight = '200px';
        element.style.minWidth = '300px';
        element.style.position = 'relative';
        element.style.display = 'block';
        
        // Get accurate dimensions after forcing them
        const containerWidth = element.offsetWidth || element.clientWidth || 500;
        const containerHeight = element.offsetHeight || element.clientHeight || 200;
        
        console.log(`Graph ${elementId} - Container: ${containerWidth}x${containerHeight}`);
        
        // Default demo data if no real data is provided
        const data = activityData || generateDemoActivityData();
        
        // Use explicit, fixed dimensions for reliability
        const fixedWidth = containerWidth;
        const fixedHeight = containerHeight;
        
        // Chart configuration with fixed padding
        const config = {
            width: fixedWidth,
            height: fixedHeight,
            paddingX: Math.round(fixedWidth * 0.05), // 5% of width
            paddingY: Math.round(fixedHeight * 0.15)  // 15% of height
        };
        
        // Create SVG element with explicit dimensions
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('width', fixedWidth);
        svg.setAttribute('height', fixedHeight);
        svg.setAttribute('viewBox', `0 0 ${fixedWidth} ${fixedHeight}`);
        svg.setAttribute('preserveAspectRatio', 'none');
        svg.setAttribute('class', 'activity-graph');
        svg.style.display = 'block';
        svg.style.position = 'absolute';
        svg.style.top = '0';
        svg.style.left = '0';
        element.appendChild(svg);
        
        // Calculate chart area dimensions
        const chartWidth = config.width - (config.paddingX * 2);
        const chartHeight = config.height - (config.paddingY * 2);
        
        // Find max value in data
        const maxValue = Math.max(...data.map(d => d.players));
        
        // Create gradient
        const gradient = document.createElementNS('http://www.w3.org/2000/svg', 'linearGradient');
        gradient.setAttribute('id', 'activity-gradient-' + elementId);
        gradient.setAttribute('x1', '0%');
        gradient.setAttribute('y1', '0%');
        gradient.setAttribute('x2', '0%');
        gradient.setAttribute('y2', '100%');
        
        const stop1 = document.createElementNS('http://www.w3.org/2000/svg', 'stop');
        stop1.setAttribute('offset', '0%');
        stop1.setAttribute('stop-color', 'rgba(16, 185, 129, 0.8)'); // emerald-500 with opacity
        gradient.appendChild(stop1);
        
        const stop2 = document.createElementNS('http://www.w3.org/2000/svg', 'stop');
        stop2.setAttribute('offset', '100%');
        stop2.setAttribute('stop-color', 'rgba(16, 185, 129, 0.1)'); // emerald-500 with low opacity
        gradient.appendChild(stop2);
        
        const defs = document.createElementNS('http://www.w3.org/2000/svg', 'defs');
        defs.appendChild(gradient);
        svg.appendChild(defs);
        
        // Create the path points
        let pathPoints = [];
        
        data.forEach((d, i) => {
            const x = config.paddingX + (i * (chartWidth / 23)); // 0-23 hours
            const y = config.paddingY + chartHeight - ((d.players / maxValue) * chartHeight);
            
            if (i === 0) {
                pathPoints.push(`M ${x} ${y}`);
            } else {
                pathPoints.push(`L ${x} ${y}`);
            }
        });
        
        // Close the path for fill
        const lastX = config.paddingX + (23 * (chartWidth / 23));
        pathPoints.push(`L ${lastX} ${config.paddingY + chartHeight}`);
        pathPoints.push(`L ${config.paddingX} ${config.paddingY + chartHeight}`);
        pathPoints.push('Z');
        
        // Create the filled area
        const areaPath = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        areaPath.setAttribute('d', pathPoints.join(' '));
        areaPath.setAttribute('fill', `url(#activity-gradient-${elementId})`);
        areaPath.setAttribute('class', 'activity-area');
        svg.appendChild(areaPath);
        
        // Create the line (without the closing part)
        pathPoints.splice(24, 3); // Remove the last 3 commands that close the path
        
        const linePath = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        linePath.setAttribute('d', pathPoints.join(' '));
        linePath.setAttribute('stroke', '#10b981'); // emerald-500
        linePath.setAttribute('stroke-width', '2');
        linePath.setAttribute('fill', 'none');
        linePath.setAttribute('class', 'activity-line');
        svg.appendChild(linePath);
        
        // Add data points
        data.forEach((d, i) => {
            const x = config.paddingX + (i * (chartWidth / 23));
            const y = config.paddingY + chartHeight - ((d.players / maxValue) * chartHeight);
            
            // Only draw points for non-zero values to avoid cluttering
            if (d.players > 0) {
                const circle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
                circle.setAttribute('cx', x);
                circle.setAttribute('cy', y);
                circle.setAttribute('r', '3');
                circle.setAttribute('fill', '#10b981'); // emerald-500
                circle.setAttribute('class', 'activity-point');
                
                // Add tooltip data
                circle.setAttribute('data-hour', d.hour);
                circle.setAttribute('data-players', d.players);
                
                svg.appendChild(circle);
            }
        });
    }
    
    // Initial render
    renderGraph();
    
    // Setup resize observer to redraw the chart if the container size changes
    const resizeObserver = new ResizeObserver(() => {
        renderGraph();
    });
    
    const element = document.getElementById(elementId);
    if (element) {
        resizeObserver.observe(element);
    }
    
    // Return the teardown function to clean up the resize observer
    return () => {
        if (element) {
            resizeObserver.unobserve(element);
        }
    };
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