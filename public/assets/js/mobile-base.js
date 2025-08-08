/**
 * Mobile Base JavaScript Functions
 * Shared utilities for all modules
 */

// Mobile Menu Toggle
function toggleMenu() {
    const menu = document.getElementById('mobileMenu');
    const overlay = document.getElementById('menuOverlay');

    if (menu && overlay) {
        menu.classList.toggle('open');
        overlay.classList.toggle('open');
    }
}

// Navigation Helper
function navigateTo(url) {
    // Close menu first if open
    const menu = document.getElementById('mobileMenu');
    const overlay = document.getElementById('menuOverlay');

    if (menu && overlay) {
        menu.classList.remove('open');
        overlay.classList.remove('open');
    }

    // Small delay for smooth animation
    setTimeout(() => {
        window.location.href = url;
    }, 100);
}

// Go Back Function
function goBack() {
    if (window.history.length > 1) {
        window.history.back();
    } else {
        window.location.href = 'dashboard.php';
    }
}

// Show/Hide Loading
function showLoading(element) {
    if (element) {
        element.innerHTML = '<div class="loading"><div class="spinner"></div>Loading...</div>';
    }
}

function hideLoading(element, content) {
    if (element) {
        element.innerHTML = content;
    }
}

// Message Helper
function showMessage(type, text, container = 'body') {
    const messageDiv = document.createElement('div');
    messageDiv.className = `message message-${type}`;
    messageDiv.textContent = text;

    const target = typeof container === 'string' ? document.querySelector(container) : container;
    if (target) {
        target.insertBefore(messageDiv, target.firstChild);

        // Auto remove after 5 seconds
        setTimeout(() => {
            if (messageDiv.parentNode) {
                messageDiv.parentNode.removeChild(messageDiv);
            }
        }, 5000);
    }
}

// Form Validation Helper
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;

    const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
    let isValid = true;

    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.style.borderColor = '#dc2626';
            isValid = false;
        } else {
            input.style.borderColor = '#d1d5db';
        }
    });

    return isValid;
}

// Search Functionality
function setupSearch(searchInputId, searchTargetClass) {
    const searchInput = document.getElementById(searchInputId);
    if (!searchInput) return;

    searchInput.addEventListener('input', function () {
        const searchTerm = this.value.toLowerCase();
        const items = document.querySelectorAll(`.${searchTargetClass}`);

        items.forEach(item => {
            const text = item.textContent.toLowerCase();
            if (text.includes(searchTerm)) {
                item.style.display = '';
            } else {
                item.style.display = 'none';
            }
        });
    });
}

// Confirm Dialog
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

// Format Currency
function formatCurrency(amount) {
    return '₹' + parseFloat(amount).toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

// Format Date
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-IN', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

// Auto-resize textarea
function autoResizeTextarea() {
    const textareas = document.querySelectorAll('.form-textarea');
    textareas.forEach(textarea => {
        textarea.addEventListener('input', function () {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });
    });
}

// Initialize base functionality
document.addEventListener('DOMContentLoaded', function () {
    // Auto-resize textareas
    autoResizeTextarea();

    // Close mobile menu when clicking outside
    document.addEventListener('click', function (e) {
        const menu = document.getElementById('mobileMenu');
        const menuBtn = document.querySelector('.menu-btn');
        const overlay = document.getElementById('menuOverlay');

        if (menu && menu.classList.contains('open') &&
            !menu.contains(e.target) &&
            !menuBtn.contains(e.target)) {
            toggleMenu();
        }
    });

    // Handle form submission feedback
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function () {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<div class="spinner"></div>Processing...';

                // Re-enable after 5 seconds as fallback
                setTimeout(() => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = submitBtn.getAttribute('data-original-text') || 'Submit';
                }, 5000);
            }
        });
    });
});
