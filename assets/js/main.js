// ============================================================
// MAQ - Main JavaScript (Fixed Password Toggle + Utilities)
// ============================================================

// Fixed password toggle function
function togglePassword(inputId, btnId) {
    const input = document.getElementById(inputId);
    const btn = document.getElementById(btnId);
    
    if (!input || !btn) {
        console.warn('Password toggle elements not found:', inputId, btnId);
        return;
    }
    
    // Remove any existing listeners to prevent duplicates
    btn.removeEventListener('click', btn._toggleHandler);
    
    btn._toggleHandler = function() {
        const isPassword = input.getAttribute('type') === 'password';
        input.setAttribute('type', isPassword ? 'text' : 'password');
        btn.textContent = isPassword ? '🙈' : '👁';
        btn.title = isPassword ? 'Hide password' : 'Show password';
    };
    
    btn.addEventListener('click', btn._toggleHandler);
}

// Auto-dismiss alerts/toasts
document.addEventListener('DOMContentLoaded', function() {
    // Auto-dismiss alerts
    document.querySelectorAll('[data-auto-dismiss]').forEach(function(el) {
        setTimeout(function() {
            el.style.opacity = '0';
            el.style.transition = 'opacity 0.4s ease-out';
            setTimeout(function() { 
                if (el.parentNode) el.remove(); 
            }, 400);
        }, parseInt(el.dataset.autoDismiss) || 5000);
    });

    // Toast notifications
    function showToast(message, type = 'success') {
        const container = document.getElementById('toast-container');
        if (!container) return;
        
        const toast = document.createElement('div');
        toast.className = `toast toast-${type} animate-in-slide-right`;
        toast.textContent = message;
        
        container.appendChild(toast);
        setTimeout(() => toast.remove(), 4000);
    }

    // Make showToast globally available
    window.showToast = showToast;
});

// Smooth scrolling for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
});