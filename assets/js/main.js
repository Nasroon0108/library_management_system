// Initialize tooltips
var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl);
});

// Initialize popovers
var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
    return new bootstrap.Popover(popoverTriggerEl);
});

// Close flash messages after 5 seconds
setTimeout(function() {
    var alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        var fadeEffect = setInterval(function() {
            if (!alert.style.opacity) {
                alert.style.opacity = 1;
            }
            if (alert.style.opacity > 0) {
                alert.style.opacity -= 0.1;
            } else {
                clearInterval(fadeEffect);
                alert.remove();
            }
        }, 100);
    });
}, 5000);

// Enable dropdowns on hover for desktop
if (window.innerWidth > 768) { // Desktop view
    var dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
    var dropdownList = dropdownElementList.map(function (dropdownToggleEl) {
        return new bootstrap.Dropdown(dropdownToggleEl);
    });

    // Show dropdown on hover
    var dropdownItems = document.querySelectorAll('.dropdown');
    dropdownItems.forEach(function(item) {
        item.addEventListener('mouseenter', function() {
            var dropdown = bootstrap.Dropdown.getInstance(this.querySelector('.dropdown-toggle'));
            if (dropdown) {
                dropdown.show();
            }
        });
        
        item.addEventListener('mouseleave', function() {
            var dropdown = bootstrap.Dropdown.getInstance(this.querySelector('.dropdown-toggle'));
            if (dropdown) {
                dropdown.hide();
            }
        });
    });
}
