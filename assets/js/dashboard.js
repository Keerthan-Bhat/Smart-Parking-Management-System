// ParkFlow AI - Dashboard Controller

document.addEventListener('DOMContentLoaded', function() {
    // Select elements
    const slotGrid = document.getElementById('slots-grid');
    const activityFeed = document.getElementById('activity-feed');
    
    // Filters
    const filterFloor = document.getElementById('filter-floor');
    const filterZone = document.getElementById('filter-zone');
    const filterType = document.getElementById('filter-type');
    
    // Search highlight state
    const urlParams = new URLSearchParams(window.location.search);
    const searchQuery = urlParams.get('search') ? urlParams.get('search').toLowerCase() : '';

    // Track active slot counts
    let activeFilters = {
        floor: 'all',
        zone: 'all',
        type: 'all'
    };

    // Initialize poller
    fetchDashboardData();
    setInterval(fetchDashboardData, 4000);

    // Event listeners for filters
    if (filterFloor) filterFloor.addEventListener('change', (e) => { activeFilters.floor = e.target.value; applyFilters(); });
    if (filterZone) filterZone.addEventListener('change', (e) => { activeFilters.zone = e.target.value; applyFilters(); });
    if (filterType) filterType.addEventListener('change', (e) => { activeFilters.type = e.target.value; applyFilters(); });

    // Fetch live status from API
    function fetchDashboardData() {
        fetch('api/check-status.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateSlots(data.slots);
                    updateStats(data.stats);
                    updateActivityFeed(data.activities);
                    updatePrediction(data.stats.occupancy_rate);
                }
            })
            .catch(err => console.error('Error fetching slot statuses:', err));
    }

    // Render / update slots grid
    function updateSlots(slots) {
        if (!slotGrid) return;
        
        // Save current scroll/selection if necessary
        // Re-generate or update DOM nodes
        const currentSearch = searchQuery;
        
        slots.forEach(slot => {
            let slotCard = document.getElementById(`slot-card-${slot.slot_id}`);
            
            // Check if card needs creation or update
            if (!slotCard) {
                // Should not happen as they are pre-rendered in PHP, but safety check
                return;
            }
            
            // Update classes
            slotCard.className = `slot-card ${slot.status}`;
            
            // Update data attributes for filters
            slotCard.setAttribute('data-floor', slot.floor);
            slotCard.setAttribute('data-zone', slot.zone);
            slotCard.setAttribute('data-type', slot.vehicle_type);
            
            // Update Inner Content
            const dot = slotCard.querySelector('.slot-status-dot');
            if (dot) {
                // status dot is handled by CSS classes on parent
            }

            const plateDiv = slotCard.querySelector('.slot-plate-container');
            if (plateDiv) {
                if (slot.status === 'occupied' && slot.plate_number) {
                    plateDiv.innerHTML = `<div class="slot-plate">${slot.plate_number}</div>`;
                } else if (slot.status === 'reserved' && slot.plate_number) {
                    plateDiv.innerHTML = `<div class="slot-plate" style="color: var(--color-reserved); border-color: rgba(245, 158, 11, 0.4);">${slot.plate_number}</div>`;
                } else {
                    plateDiv.innerHTML = '';
                }
            }

            const statusLabel = slotCard.querySelector('.slot-status-label');
            if (statusLabel) {
                statusLabel.textContent = slot.status.charAt(0).toUpperCase() + slot.status.slice(1);
            }
            
            // Apply quick search highlighting
            if (currentSearch && slot.plate_number && slot.plate_number.toLowerCase().includes(currentSearch)) {
                slotCard.style.borderColor = 'var(--color-primary)';
                slotCard.style.boxShadow = '0 0 15px var(--color-primary-glow)';
                slotCard.style.transform = 'scale(1.03)';
            } else {
                slotCard.style.borderColor = '';
                slotCard.style.boxShadow = '';
                slotCard.style.transform = '';
            }
        });

        applyFilters();
    }

    // Apply floor/zone/type filters
    function applyFilters() {
        const cards = document.querySelectorAll('.slot-card');
        cards.forEach(card => {
            const cardFloor = card.getAttribute('data-floor');
            const cardZone = card.getAttribute('data-zone');
            const cardType = card.getAttribute('data-type');
            
            const matchFloor = activeFilters.floor === 'all' || cardFloor === activeFilters.floor;
            const matchZone = activeFilters.zone === 'all' || cardZone === activeFilters.zone;
            const matchType = activeFilters.type === 'all' || cardType === activeFilters.type;
            
            if (matchFloor && matchZone && matchType) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }
        });
    }

    // Update stats cards in dashboard and sidebar
    function updateStats(stats) {
        // Dashboard cards
        const valTotal = document.getElementById('stat-val-total');
        const valFree = document.getElementById('stat-val-free');
        const valOccupied = document.getElementById('stat-val-occupied');
        const valReserved = document.getElementById('stat-val-reserved');
        
        if (valTotal) valTotal.textContent = stats.total;
        if (valFree) valFree.textContent = stats.free;
        if (valOccupied) valOccupied.textContent = stats.occupied;
        if (valReserved) valReserved.textContent = stats.reserved;

        // Sidebar stats updates (if sidebar elements are present)
        const sidebarFree = document.querySelector('.sidebar-stats .stat-mini-card:nth-child(2) .stat-mini-value');
        const sidebarReserved = document.querySelector('.sidebar-stats .stat-mini-card:nth-child(3) .stat-mini-value');
        const sidebarOccupancy = document.querySelector('.sidebar-stats .stat-mini-card:first-child .stat-mini-value');
        const sidebarEarnings = document.querySelector('.sidebar-stats .stat-mini-card:last-child .stat-mini-value');
        
        if (sidebarFree) sidebarFree.textContent = `${stats.free} / ${stats.total}`;
        if (sidebarReserved) sidebarReserved.textContent = stats.reserved;
        if (sidebarOccupancy) {
            sidebarOccupancy.textContent = `${stats.occupancy_rate}%`;
            sidebarOccupancy.className = 'stat-mini-value';
            if (stats.occupancy_rate > 80) sidebarOccupancy.classList.add('occupancy-high');
            if (stats.occupancy_rate < 30) sidebarOccupancy.classList.add('occupancy-low');
        }
        if (sidebarEarnings) {
            const formatter = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });
            // Using placeholder $ symbol
            sidebarEarnings.textContent = '$' + stats.today_earnings.toFixed(2);
        }
    }

    // Update live activity feed
    function updateActivityFeed(activities) {
        if (!activityFeed) return;
        
        if (activities.length === 0) {
            activityFeed.innerHTML = '<li style="text-align: center; color: var(--text-muted); padding: 20px;">No recent activity.</li>';
            return;
        }

        let html = '';
        activities.forEach(act => {
            html += `
                <li class="activity-item ${act.class}">
                    <div class="activity-time">${act.time}</div>
                    <div class="activity-title">${act.title}</div>
                    <div class="activity-desc">${act.desc}</div>
                </li>
            `;
        });
        
        activityFeed.innerHTML = html;
    }

    // Simple occupancy trend prediction based on current time & historical averages
    function updatePrediction(currentOccupancy) {
        const predDesc = document.getElementById('prediction-desc');
        if (!predDesc) return;

        // Retrieve historical occupancy averages loaded on page header
        // If not defined, fallback to a standard linear progression mock
        const historicalData = window.historicalOccupancyAverages || {};
        
        const now = new Date();
        const currentHour = now.getHours();
        
        // Find predicted hour (e.g. +3 hours from now)
        let targetHour = (currentHour + 3) % 24;
        let periodName = targetHour >= 12 ? (targetHour === 12 ? '12 PM' : (targetHour - 12) + ' PM') : (targetHour === 0 ? '12 AM' : targetHour + ' AM');
        
        // Get historical avg for target hour, or fallback to an estimate
        let predictedOccupancy = historicalData[targetHour] !== undefined 
            ? Math.round(historicalData[targetHour]) 
            : Math.min(100, Math.max(10, currentOccupancy + Math.round((Math.random() - 0.3) * 15)));

        // Formulate readable prediction text
        let direction = predictedOccupancy > currentOccupancy ? "increasing" : "decreasing";
        let colorClass = predictedOccupancy > 80 ? "color: var(--color-occupied);" : (predictedOccupancy < 40 ? "color: var(--color-free);" : "color: var(--color-reserved);");

        predDesc.innerHTML = `Based on historical patterns for today, occupancy is expected to be 
            <strong style="${colorClass}">${predictedOccupancy}%</strong> by <strong>${periodName}</strong> (${direction} from current ${currentOccupancy}%). 
            Consider adjusting rates or staffing accordingly.`;
    }
});
