// ParkFlow AI - Global Frontend Interactions

document.addEventListener('DOMContentLoaded', function() {
    
    // 1. Mobile Sidebar Hamburger Menu Toggle
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const sidebarMenu = document.getElementById('sidebar-menu');
    
    if (sidebarToggle && sidebarMenu) {
        sidebarToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            sidebarMenu.classList.toggle('active');
        });

        // Close sidebar when clicking outside of it on mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 768) {
                const isClickInside = sidebarMenu.contains(e.target) || sidebarToggle.contains(e.target);
                if (!isClickInside && sidebarMenu.classList.contains('active')) {
                    sidebarMenu.classList.remove('active');
                }
            }
        });
    }

    // 2. Auto-dismiss Flash Alerts after 5 seconds
    const flashAlerts = document.querySelectorAll('.flash-message');
    flashAlerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.remove();
            }, 500);
        }, 5000);
    });
});

// 3. Receipt Printing Utility
function printReceipt() {
    window.print();
}

// 4. Modal Helper functions
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden'; // Lock background scroll
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = ''; // Unlock background scroll
    }
}
