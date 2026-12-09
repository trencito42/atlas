/**
 * Simple fallback activity graph in case Chart.js fails to load
 */
(function() {
    // Register a fallback for the activity graph
    window.activityGraphFallback = function(elementId) {
        const container = document.getElementById(elementId);
        if (!container) return;
        
        // Check if container is empty (meaning Chart.js failed)
        if (container.childElementCount === 0) {
            console.log('Using fallback graph rendering for', elementId);
            
            // Generate some data
            const data = generateDemoActivityData();
            
            // Create a simple canvas
            const canvas = document.createElement('canvas');
            canvas.width = container.clientWidth || 500;
            canvas.height = 200;
            container.appendChild(canvas);
            
            // Render a basic graph
            const ctx = canvas.getContext('2d');
            renderSimpleGraph(ctx, canvas.width, canvas.height, data);
        }
    };
    
    // Simple graph rendering function
    function renderSimpleGraph(ctx, width, height, data) {
        const padding = { top: 20, right: 20, bottom: 30, left: 20 };
        const chartWidth = width - padding.left - padding.right;
        const chartHeight = height - padding.top - padding.bottom;
        
        // Clear canvas
        ctx.clearRect(0, 0, width, height);
        
        // Find max value
        const maxValue = Math.max(...data.map(d => d.players), 10);
        
        // Draw background
        ctx.fillStyle = 'rgba(39, 39, 42, 0.3)';
        ctx.fillRect(0, 0, width, height);
        
        // Create gradient for area
        const gradient = ctx.createLinearGradient(0, padding.top, 0, height - padding.bottom);
        gradient.addColorStop(0, 'rgba(16, 185, 129, 0.6)');
        gradient.addColorStop(1, 'rgba(16, 185, 129, 0.05)');
        
        // Draw area
        ctx.beginPath();
        ctx.moveTo(padding.left, height - padding.bottom);
        
        data.forEach((point, i) => {
            const x = padding.left + (i * (chartWidth / 23));
            const y = height - padding.bottom - ((point.players / maxValue) * chartHeight);
            ctx.lineTo(x, y);
        });
        
        ctx.lineTo(padding.left + chartWidth, height - padding.bottom);
        ctx.lineTo(padding.left, height - padding.bottom);
        ctx.closePath();
        ctx.fillStyle = gradient;
        ctx.fill();
        
        // Draw line
        ctx.beginPath();
        data.forEach((point, i) => {
            const x = padding.left + (i * (chartWidth / 23));
            const y = height - padding.bottom - ((point.players / maxValue) * chartHeight);
            
            if (i === 0) {
                ctx.moveTo(x, y);
            } else {
                ctx.lineTo(x, y);
            }
        });
        ctx.strokeStyle = '#10b981';
        ctx.lineWidth = 2;
        ctx.stroke();
        
        // Draw points
        data.forEach((point, i) => {
            if (point.players > 0) {
                const x = padding.left + (i * (chartWidth / 23));
                const y = height - padding.bottom - ((point.players / maxValue) * chartHeight);
                
                ctx.beginPath();
                ctx.arc(x, y, 3, 0, Math.PI * 2);
                ctx.fillStyle = '#10b981';
                ctx.fill();
            }
        });
        
        // Add time labels
        ctx.fillStyle = '#94a3b8';
        ctx.font = '10px sans-serif';
        ctx.textAlign = 'center';
        
        [0, 6, 12, 18, 23].forEach(hour => {
            const x = padding.left + (hour * (chartWidth / 23));
            ctx.fillText(`${hour}:00`, x, height - 10);
        });
    }
})();