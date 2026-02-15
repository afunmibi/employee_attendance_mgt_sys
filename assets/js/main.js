<?php
/**
 * Main JavaScript File
 */
?>

// Main Application Module
const App = {
    // Initialize application
    init: function() {
        this.initTooltips();
        this.initPopovers();
        this.initDataTables();
        this.initFlatpickr();
        this.initConfirmations();
        this.initFormValidation();
        this.initAutoLogout();
    },
    
    // Initialize Bootstrap tooltips
    initTooltips: function() {
        const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
        tooltipTriggerList.forEach(el => new bootstrap.Tooltip(el));
    },
    
    // Initialize Bootstrap popovers
    initPopovers: function() {
        const popoverTriggerList = document.querySelectorAll('[data-bs-toggle="popover"]');
        popoverTriggerList.forEach(el => new bootstrap.Popover(el));
    },
    
    // Initialize DataTables
    initDataTables: function() {
        if (typeof $.fn.DataTable !== 'undefined') {
            $('.datatable').DataTable({
                responsive: true,
                pageLength: 25,
                language: {
                    search: '<i class="fas fa-search"></i>',
                    searchPlaceholder: 'Search...'
                }
            });
        }
    },
    
    // Initialize Flatpickr date pickers
    initFlatpickr: function() {
        if (typeof flatpickr !== 'undefined') {
            flatpickr('.datepicker', {
                dateFormat: 'Y-m-d',
                maxDate: 'today'
            });
            
            flatpickr('.daterange', {
                mode: 'range',
                dateFormat: 'Y-m-d',
                maxDate: 'today'
            });
        }
    },
    
    // Initialize confirmation dialogs
    initConfirmations: function() {
        document.querySelectorAll('[data-confirm]').forEach(el => {
            el.addEventListener('click', function(e) {
                const message = this.dataset.confirm || 'Are you sure?';
                if (!confirm(message)) {
                    e.preventDefault();
                }
            });
        });
    },
    
    // Initialize form validation
    initFormValidation: function() {
        document.querySelectorAll('form[data-validate]').forEach(form => {
            form.addEventListener('submit', function(e) {
                let valid = true;
                
                // Check required fields
                this.querySelectorAll('[required]').forEach(field => {
                    if (!field.value.trim()) {
                        valid = false;
                        field.classList.add('is-invalid');
                    } else {
                        field.classList.remove('is-invalid');
                    }
                });
                
                if (!valid) {
                    e.preventDefault();
                    App.showToast('Please fill in all required fields', 'error');
                }
            });
        });
    },
    
    // Initialize auto-logout warning
    initAutoLogout: function() {
        const warningTime = 300; // 5 minutes before expiration
        let warningShown = false;
        
        setInterval(() => {
            if (!warningShown) {
                fetch(window.APP_URL + '/ajax/check_session.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.remaining < warningTime) {
                            warningShown = true;
                            App.showSessionWarning(data.remaining);
                        }
                    });
            }
        }, 60000); // Check every minute
    },
    
    // Show session warning
    showSessionWarning: function(remaining) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Session Expiring!',
                html: `Your session will expire in ${Math.ceil(remaining / 60)} minutes.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Extend Session',
                cancelButtonText: 'Logout'
            }).then((result) => {
                if (result.isConfirmed) {
                    App.extendSession();
                } else {
                    window.location.href = window.APP_URL + '/auth/logout.php';
                }
            });
        }
    },
    
    // Extend session
    extendSession: function() {
        fetch(window.APP_URL + '/ajax/extend_session.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    App.showToast('Session extended successfully', 'success');
                }
            });
    },
    
    // Show toast notification
    showToast: function(message, type = 'info') {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                text: message,
                icon: type,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
        } else {
            alert(message);
        }
    },
    
    // Show loading spinner
    showLoading: function(element) {
        element.classList.add('loading');
        element.disabled = true;
    },
    
    // Hide loading spinner
    hideLoading: function(element) {
        element.classList.remove('loading');
        element.disabled = false;
    },
    
    // AJAX helper
    ajax: function(url, options = {}) {
        const defaultOptions = {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            }
        };
        
        return fetch(url, { ...defaultOptions, ...options })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            });
    },
    
    // Format date
    formatDate: function(date, format = 'MMM DD, YYYY') {
        const d = new Date(date);
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        
        return format
            .replace('YYYY', d.getFullYear())
            .replace('MM', String(d.getMonth() + 1).padStart(2, '0'))
            .replace('MMM', months[d.getMonth()])
            .replace('DD', String(d.getDate()).padStart(2, '0'));
    },
    
    // Format time
    formatTime: function(time) {
        if (!time) return '--:--';
        const [hours, minutes] = time.split(':');
        const h = parseInt(hours);
        const ampm = h >= 12 ? 'PM' : 'AM';
        const h12 = h % 12 || 12;
        return `${h12}:${minutes} ${ampm}`;
    },
    
    // Debounce function
    debounce: function(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    },
    
    // Throttle function
    throttle: function(func, limit) {
        let inThrottle;
        return function(...args) {
            if (!inThrottle) {
                func.apply(this, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }
};

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    App.init();
});

// Handle AJAX errors globally
window.addEventListener('error', function(e) {
    console.error('Global error:', e.error);
});

// Handle unhandled promise rejections
window.addEventListener('unhandledrejection', function(e) {
    console.error('Unhandled promise rejection:', e.reason);
});

// Export for use in other scripts
window.App = App;
