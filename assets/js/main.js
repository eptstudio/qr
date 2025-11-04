/* Restaurant QR Menu System - Main JavaScript */

// Global Configuration
const Config = {
    API_BASE_URL: '',
    TOAST_DURATION: 3000,
    AUTO_REFRESH_INTERVAL: 30000,
    CART_STORAGE_KEY: 'restaurant_cart',
    DEBUG: false
};

// Utility Functions
const Utils = {
    // Log function for debugging
    log: function(message, type = 'info') {
        if (Config.DEBUG) {
            console[type](message);
        }
    },

    // Format price with currency
    formatPrice: function(price, currency = 'TL') {
        return parseFloat(price).toLocaleString('tr-TR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + ` ${currency}`;
    },

    // Format date
    formatDate: function(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('tr-TR') + ' ' + date.toLocaleTimeString('tr-TR', {
            hour: '2-digit',
            minute: '2-digit'
        });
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
        return function() {
            const args = arguments;
            const context = this;
            if (!inThrottle) {
                func.apply(context, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    },

    // Generate unique ID
    generateId: function() {
        return Date.now().toString(36) + Math.random().toString(36).substr(2);
    },

    // Sanitize HTML
    sanitizeHtml: function(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    },

    // Get URL parameters
    getUrlParameter: function(name) {
        const urlParams = new URLSearchParams(window.location.search);
        return urlParams.get(name);
    },

    // Set URL parameter
    setUrlParameter: function(name, value) {
        const url = new URL(window.location);
        url.searchParams.set(name, value);
        window.history.pushState({}, '', url);
    },

    // Remove URL parameter
    removeUrlParameter: function(name) {
        const url = new URL(window.location);
        url.searchParams.delete(name);
        window.history.pushState({}, '', url);
    }
};

// API Helper
const API = {
    // Generic API call
    call: async function(endpoint, options = {}) {
        const defaultOptions = {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        };

        const finalOptions = { ...defaultOptions, ...options };
        
        try {
            Utils.log(`API Call: ${endpoint}`, 'info');
            const response = await fetch(Config.API_BASE_URL + endpoint, finalOptions);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            Utils.log(`API Response: ${endpoint}`, 'info');
            Utils.log(data, 'debug');
            
            return data;
        } catch (error) {
            Utils.log(`API Error: ${endpoint} - ${error.message}`, 'error');
            throw error;
        }
    },

    // GET request
    get: function(endpoint) {
        return this.call(endpoint);
    },

    // POST request
    post: function(endpoint, data) {
        return this.call(endpoint, {
            method: 'POST',
            body: JSON.stringify(data)
        });
    },

    // PUT request
    put: function(endpoint, data) {
        return this.call(endpoint, {
            method: 'PUT',
            body: JSON.stringify(data)
        });
    },

    // DELETE request
    delete: function(endpoint) {
        return this.call(endpoint, {
            method: 'DELETE'
        });
    }
};

// Toast Notification System
const Toast = {
    container: null,

    // Initialize toast container
    init: function() {
        if (!this.container) {
            this.container = document.createElement('div');
            this.container.id = 'toast-container';
            this.container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            this.container.style.zIndex = '1100';
            document.body.appendChild(this.container);
        }
    },

    // Show toast
    show: function(message, type = 'info', duration = Config.TOAST_DURATION) {
        this.init();

        const toastId = Utils.generateId();
        const toast = document.createElement('div');
        toast.id = toastId;
        toast.className = `toast align-items-center text-white bg-${type} border-0`;
        toast.setAttribute('role', 'alert');
        toast.setAttribute('aria-live', 'assertive');
        toast.setAttribute('aria-atomic', 'true');

        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">
                    <i class="fas fa-${this.getIcon(type)} me-2"></i>
                    ${Utils.sanitizeHtml(message)}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" 
                        data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        `;

        this.container.appendChild(toast);

        // Initialize Bootstrap toast
        const bsToast = new bootstrap.Toast(toast, {
            autohide: duration > 0,
            delay: duration
        });

        // Remove toast from DOM after hidden
        toast.addEventListener('hidden.bs.toast', () => {
            toast.remove();
        });

        bsToast.show();
        return toastId;
    },

    // Get icon for toast type
    getIcon: function(type) {
        const icons = {
            success: 'check-circle',
            error: 'exclamation-triangle',
            warning: 'exclamation-triangle',
            info: 'info-circle',
            primary: 'info-circle',
            secondary: 'info-circle',
            danger: 'exclamation-triangle'
        };
        return icons[type] || 'info-circle';
    },

    // Toast shortcuts
    success: function(message, duration) {
        return this.show(message, 'success', duration);
    },

    error: function(message, duration) {
        return this.show(message, 'danger', duration);
    },

    warning: function(message, duration) {
        return this.show(message, 'warning', duration);
    },

    info: function(message, duration) {
        return this.show(message, 'info', duration);
    }
};

// Loading Overlay
const Loading = {
    overlay: null,

    // Show loading overlay
    show: function(message = 'Yükleniyor...') {
        this.hide(); // Remove existing overlay

        this.overlay = document.createElement('div');
        this.overlay.className = 'loading-overlay';
        this.overlay.innerHTML = `
            <div class="loading-content">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <div class="loading-text mt-3">${Utils.sanitizeHtml(message)}</div>
            </div>
        `;

        // Add styles
        this.overlay.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            color: white;
            text-align: center;
        `;

        document.body.appendChild(this.overlay);
    },

    // Hide loading overlay
    hide: function() {
        if (this.overlay) {
            this.overlay.remove();
            this.overlay = null;
        }
    }
};

// Form Utilities
const FormUtils = {
    // Serialize form data
    serialize: function(form) {
        const formData = new FormData(form);
        const data = {};
        
        for (let [key, value] of formData.entries()) {
            if (data[key]) {
                if (Array.isArray(data[key])) {
                    data[key].push(value);
                } else {
                    data[key] = [data[key], value];
                }
            } else {
                data[key] = value;
            }
        }
        
        return data;
    },

    // Validate form
    validate: function(form, rules = {}) {
        const errors = [];
        const data = this.serialize(form);

        for (let field in rules) {
            const rule = rules[field];
            const value = data[field];

            if (rule.required && (!value || value.trim() === '')) {
                errors.push(`${rule.label || field} gereklidir`);
                continue;
            }

            if (value && rule.minLength && value.length < rule.minLength) {
                errors.push(`${rule.label || field} en az ${rule.minLength} karakter olmalıdır`);
            }

            if (value && rule.maxLength && value.length > rule.maxLength) {
                errors.push(`${rule.label || field} en fazla ${rule.maxLength} karakter olmalıdır`);
            }

            if (value && rule.pattern && !rule.pattern.test(value)) {
                errors.push(rule.message || `${rule.label || field} geçersiz format`);
            }

            if (value && rule.min && parseFloat(value) < rule.min) {
                errors.push(`${rule.label || field} en az ${rule.min} olmalıdır`);
            }

            if (value && rule.max && parseFloat(value) > rule.max) {
                errors.push(`${rule.label || field} en fazla ${rule.max} olmalıdır`);
            }
        }

        return {
            isValid: errors.length === 0,
            errors: errors,
            data: data
        };
    },

    // Reset form
    reset: function(form) {
        form.reset();
        
        // Remove validation classes
        form.querySelectorAll('.is-valid, .is-invalid').forEach(element => {
            element.classList.remove('is-valid', 'is-invalid');
        });

        // Remove error messages
        form.querySelectorAll('.invalid-feedback').forEach(element => {
            element.remove();
        });
    },

    // Show field error
    showFieldError: function(field, message) {
        field.classList.add('is-invalid');
        field.classList.remove('is-valid');

        // Remove existing error message
        const existingError = field.parentNode.querySelector('.invalid-feedback');
        if (existingError) {
            existingError.remove();
        }

        // Add new error message
        const errorDiv = document.createElement('div');
        errorDiv.className = 'invalid-feedback';
        errorDiv.textContent = message;
        field.parentNode.appendChild(errorDiv);
    },

    // Show field success
    showFieldSuccess: function(field) {
        field.classList.add('is-valid');
        field.classList.remove('is-invalid');

        // Remove error message
        const existingError = field.parentNode.querySelector('.invalid-feedback');
        if (existingError) {
            existingError.remove();
        }
    }
};

// Storage Utilities
const Storage = {
    // Set item in localStorage
    set: function(key, value) {
        try {
            localStorage.setItem(key, JSON.stringify(value));
            return true;
        } catch (error) {
            Utils.log(`Storage set error: ${error.message}`, 'error');
            return false;
        }
    },

    // Get item from localStorage
    get: function(key, defaultValue = null) {
        try {
            const item = localStorage.getItem(key);
            return item ? JSON.parse(item) : defaultValue;
        } catch (error) {
            Utils.log(`Storage get error: ${error.message}`, 'error');
            return defaultValue;
        }
    },

    // Remove item from localStorage
    remove: function(key) {
        try {
            localStorage.removeItem(key);
            return true;
        } catch (error) {
            Utils.log(`Storage remove error: ${error.message}`, 'error');
            return false;
        }
    },

    // Clear localStorage
    clear: function() {
        try {
            localStorage.clear();
            return true;
        } catch (error) {
            Utils.log(`Storage clear error: ${error.message}`, 'error');
            return false;
        }
    }
};

// Event Emitter
class EventEmitter {
    constructor() {
        this.events = {};
    }

    on(event, callback) {
        if (!this.events[event]) {
            this.events[event] = [];
        }
        this.events[event].push(callback);
    }

    off(event, callback) {
        if (!this.events[event]) return;
        this.events[event] = this.events[event].filter(cb => cb !== callback);
    }

    emit(event, ...args) {
        if (!this.events[event]) return;
        this.events[event].forEach(callback => callback(...args));
    }
}

// Global event emitter
const Events = new EventEmitter();

// Device Detection
const Device = {
    isMobile: function() {
        return window.innerWidth <= 768;
    },

    isTablet: function() {
        return window.innerWidth > 768 && window.innerWidth <= 1024;
    },

    isDesktop: function() {
        return window.innerWidth > 1024;
    },

    isTouchDevice: function() {
        return 'ontouchstart' in window || navigator.maxTouchPoints > 0;
    }
};

// Animation Utilities
const Animation = {
    // Fade in element
    fadeIn: function(element, duration = 300) {
        element.style.opacity = '0';
        element.style.display = 'block';
        
        const start = performance.now();
        
        function animate(currentTime) {
            const elapsed = currentTime - start;
            const progress = Math.min(elapsed / duration, 1);
            
            element.style.opacity = progress;
            
            if (progress < 1) {
                requestAnimationFrame(animate);
            }
        }
        
        requestAnimationFrame(animate);
    },

    // Fade out element
    fadeOut: function(element, duration = 300) {
        const start = performance.now();
        const startOpacity = parseFloat(window.getComputedStyle(element).opacity) || 1;
        
        function animate(currentTime) {
            const elapsed = currentTime - start;
            const progress = Math.min(elapsed / duration, 1);
            
            element.style.opacity = startOpacity * (1 - progress);
            
            if (progress < 1) {
                requestAnimationFrame(animate);
            } else {
                element.style.display = 'none';
            }
        }
        
        requestAnimationFrame(animate);
    },

    // Slide down element
    slideDown: function(element, duration = 300) {
        element.style.height = '0px';
        element.style.overflow = 'hidden';
        element.style.display = 'block';
        
        const targetHeight = element.scrollHeight;
        const start = performance.now();
        
        function animate(currentTime) {
            const elapsed = currentTime - start;
            const progress = Math.min(elapsed / duration, 1);
            
            element.style.height = (targetHeight * progress) + 'px';
            
            if (progress < 1) {
                requestAnimationFrame(animate);
            } else {
                element.style.height = '';
                element.style.overflow = '';
            }
        }
        
        requestAnimationFrame(animate);
    },

    // Slide up element
    slideUp: function(element, duration = 300) {
        const startHeight = element.offsetHeight;
        const start = performance.now();
        
        element.style.overflow = 'hidden';
        
        function animate(currentTime) {
            const elapsed = currentTime - start;
            const progress = Math.min(elapsed / duration, 1);
            
            element.style.height = (startHeight * (1 - progress)) + 'px';
            
            if (progress < 1) {
                requestAnimationFrame(animate);
            } else {
                element.style.display = 'none';
                element.style.height = '';
                element.style.overflow = '';
            }
        }
        
        requestAnimationFrame(animate);
    }
};

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', function() {
    Utils.log('Main JavaScript initialized', 'info');
    
    // Initialize Toast system
    Toast.init();
    
    // Emit ready event
    Events.emit('app:ready');
    
    // Handle global AJAX errors
    window.addEventListener('unhandledrejection', function(event) {
        Utils.log('Unhandled promise rejection:', 'error');
        Utils.log(event.reason, 'error');
        
        // Show user-friendly error message
        if (event.reason && event.reason.message) {
            Toast.error('Bir hata oluştu: ' + event.reason.message);
        } else {
            Toast.error('Beklenmeyen bir hata oluştu');
        }
    });
    
    // Handle online/offline status
    window.addEventListener('online', function() {
        Toast.success('İnternet bağlantısı yeniden kuruldu');
        Events.emit('app:online');
    });
    
    window.addEventListener('offline', function() {
        Toast.warning('İnternet bağlantısı kesildi');
        Events.emit('app:offline');
    });
    
    // Handle visibility change
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            Events.emit('app:hidden');
        } else {
            Events.emit('app:visible');
        }
    });
    
    // Handle resize
    window.addEventListener('resize', Utils.debounce(function() {
        Events.emit('app:resize', {
            width: window.innerWidth,
            height: window.innerHeight,
            isMobile: Device.isMobile(),
            isTablet: Device.isTablet(),
            isDesktop: Device.isDesktop()
        });
    }, 250));
});

// Export to global scope
window.RestaurantApp = {
    Config,
    Utils,
    API,
    Toast,
    Loading,
    FormUtils,
    Storage,
    Events,
    Device,
    Animation
};