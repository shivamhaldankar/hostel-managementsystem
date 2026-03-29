/**
 * Hostel Management System - JavaScript
 * Client-side functionality and validation
 */

document.addEventListener('DOMContentLoaded', function() {
    initializeNavigation();

    // Initialize modals
    initializeModals();
    
    // Form validation
    initializeFormValidation();
    
    // Close alerts after 5 seconds
    closeAlertsTimer();
});

/**
 * Initialize responsive navigation
 */
function initializeNavigation() {
    const navToggle = document.querySelector('[data-nav-toggle]');
    const navPanel = document.querySelector('[data-nav-panel]');

    if (navToggle && navPanel) {
        navToggle.addEventListener('click', function() {
            const isOpen = navPanel.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    if (window.innerWidth <= 1080) {
        const dropdownTriggers = document.querySelectorAll('.dropdown > a');
        dropdownTriggers.forEach(trigger => {
            trigger.addEventListener('click', function(e) {
                const dropdown = this.parentElement;
                if (!dropdown || !dropdown.classList.contains('dropdown')) {
                    return;
                }

                e.preventDefault();
                dropdown.classList.toggle('is-open');
            });
        });
    }
}

/**
 * Initialize modal functionality
 */
function initializeModals() {
    const modalLinks = document.querySelectorAll('a[href^="#"]');
    
    modalLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            const modalId = this.getAttribute('href').substring(1);
            const modal = document.getElementById(modalId);
            
            if (modal && modal.classList.contains('modal')) {
                e.preventDefault();
                showModal(modal);
            }
        });
    });
    
    // Close modal when clicking outside
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal')) {
            closeModal(e.target);
        }
    });
    
    // Close modal on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modals = document.querySelectorAll('.modal.active');
            modals.forEach(modal => closeModal(modal));
        }
    });
}

/**
 * Show modal
 */
function showModal(modal) {
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
}

/**
 * Close modal
 */
function closeModal(modal) {
    modal.classList.remove('active');
    document.body.style.overflow = 'auto';
}

/**
 * Initialize form validation
 */
function initializeFormValidation() {
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
            }
        });
    });
}

/**
 * Validate form fields
 */
function validateForm(form) {
    let isValid = true;
    const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
    
    inputs.forEach(input => {
        if (input.type === 'email') {
            if (!validateEmail(input.value)) {
                markFieldError(input, 'Invalid email address');
                isValid = false;
            } else {
                clearFieldError(input);
            }
        } else if (input.type === 'tel') {
            if (!validatePhone(input.value)) {
                markFieldError(input, 'Invalid phone number');
                isValid = false;
            } else {
                clearFieldError(input);
            }
        } else if (input.value.trim() === '') {
            markFieldError(input, 'This field is required');
            isValid = false;
        } else {
            clearFieldError(input);
        }
    });
    
    return isValid;
}

/**
 * Validate email format
 */
function validateEmail(email) {
    const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return regex.test(email);
}

/**
 * Validate phone format
 */
function validatePhone(phone) {
    const regex = /^[0-9\-\+\(\)\s]{10,}$/;
    return regex.test(phone);
}

/**
 * Mark field as error
 */
function markFieldError(field, message) {
    field.classList.add('error');
    
    let errorElement = field.nextElementSibling;
    if (!errorElement || !errorElement.classList.contains('form-error')) {
        errorElement = document.createElement('div');
        errorElement.classList.add('form-error');
        field.parentNode.insertBefore(errorElement, field.nextSibling);
    }
    
    errorElement.textContent = message;
}

/**
 * Clear field error
 */
function clearFieldError(field) {
    field.classList.remove('error');
    
    const errorElement = field.nextElementSibling;
    if (errorElement && errorElement.classList.contains('form-error')) {
        errorElement.remove();
    }
}

/**
 * Close alerts after timeout
 */
function closeAlertsTimer() {
    const alerts = document.querySelectorAll('.alert');
    
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.remove();
            }, 300);
        }, 5000);
    });
}

/**
 * Format currency
 */
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR'
    }).format(amount);
}

/**
 * Show loading spinner
 */
function showLoading() {
    const spinner = document.createElement('div');
    spinner.id = 'loading-spinner';
    spinner.innerHTML = '<div class="spinner"></div>';
    document.body.appendChild(spinner);
}

/**
 * Hide loading spinner
 */
function hideLoading() {
    const spinner = document.getElementById('loading-spinner');
    if (spinner) {
        spinner.remove();
    }
}

// Export functions for use in other scripts
window.formValidation = {
    validateEmail,
    validatePhone,
    validateForm
};
