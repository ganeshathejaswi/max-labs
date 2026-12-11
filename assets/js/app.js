// Common utility functions for Max Labs

// Show notification
function showNotification(message, type = 'info', duration = 5000) {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type}`;
    notification.textContent = message;
    notification.style.position = 'fixed';
    notification.style.top = '20px';
    notification.style.right = '20px';
    notification.style.zIndex = '9999';
    notification.style.maxWidth = '300px';
    notification.style.animation = 'slideInRight 0.3s ease';
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => {
            document.body.removeChild(notification);
        }, 300);
    }, duration);
}

// Format date and time
function formatDateTime(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString() + ' - ' + date.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
}

// Check if device has camera
function checkCameraSupport() {
    return !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia);
}

// Request camera permission
async function requestCameraPermission(facingMode = 'environment') {
    try {
        const stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: facingMode }
        });
        return stream;
    } catch (error) {
        console.error('Camera access denied:', error);
        throw error;
    }
}

// Stop camera stream
function stopCameraStream(stream) {
    if (stream) {
        stream.getTracks().forEach(track => track.stop());
    }
}

// Generate random string
function generateRandomString(length = 8) {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    let result = '';
    for (let i = 0; i < length; i++) {
        result += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    return result;
}

// Validate form inputs
function validateForm(formId) {
    const form = document.getElementById(formId);
    const inputs = form.querySelectorAll('input[required], select[required]');
    let isValid = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.style.borderColor = '#e53e3e';
            isValid = false;
        } else {
            input.style.borderColor = '#e2e8f0';
        }
    });
    
    return isValid;
}

// Loading spinner
function showLoading(elementId) {
    const element = document.getElementById(elementId);
    const spinner = document.createElement('div');
    spinner.className = 'loading-spinner';
    spinner.id = 'loading-spinner';
    element.appendChild(spinner);
}

function hideLoading() {
    const spinner = document.getElementById('loading-spinner');
    if (spinner) {
        spinner.remove();
    }
}

// Geolocation functions
function getCurrentLocation() {
    return new Promise((resolve, reject) => {
        if (!navigator.geolocation) {
            reject(new Error('Geolocation is not supported'));
            return;
        }
        
        navigator.geolocation.getCurrentPosition(
            position => resolve(position),
            error => reject(error),
            { timeout: 10000, enableHighAccuracy: true }
        );
    });
}

// Check if location is within allowed radius (in meters)
function isLocationAllowed(userLat, userLng, allowedLat, allowedLng, radiusMeters = 100) {
    const R = 6371e3; // Earth's radius in meters
    const φ1 = userLat * Math.PI/180;
    const φ2 = allowedLat * Math.PI/180;
    const Δφ = (allowedLat-userLat) * Math.PI/180;
    const Δλ = (allowedLng-userLng) * Math.PI/180;

    const a = Math.sin(Δφ/2) * Math.sin(Δφ/2) +
              Math.cos(φ1) * Math.cos(φ2) *
              Math.sin(Δλ/2) * Math.sin(Δλ/2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));

    const distance = R * c;
    return distance <= radiusMeters;
}

// Face detection and capture utilities
function setupFaceCapture(videoElement, canvasElement) {
    const canvas = canvasElement;
    const context = canvas.getContext('2d');
    const video = videoElement;
    
    return {
        capture: function() {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
            return canvas.toDataURL('image/jpeg', 0.8);
        },
        
        isVideoReady: function() {
            return video.videoWidth > 0 && video.videoHeight > 0;
        }
    };
}

// QR Code validation
function isValidQRCode(qrData) {
    // Basic validation - should start with QR_ and contain expected format
    return qrData && qrData.startsWith('QR_') && qrData.length > 10;
}

// Local storage helpers (for settings, preferences)
function saveToStorage(key, value) {
    try {
        localStorage.setItem(key, JSON.stringify(value));
        return true;
    } catch (error) {
        console.error('Storage error:', error);
        return false;
    }
}

function getFromStorage(key, defaultValue = null) {
    try {
        const item = localStorage.getItem(key);
        return item ? JSON.parse(item) : defaultValue;
    } catch (error) {
        console.error('Storage error:', error);
        return defaultValue;
    }
}

// Animation helpers
function fadeIn(element, duration = 300) {
    element.style.opacity = '0';
    element.style.display = 'block';
    
    let opacity = 0;
    const timer = setInterval(() => {
        opacity += 50 / duration;
        element.style.opacity = opacity;
        if (opacity >= 1) {
            clearInterval(timer);
            element.style.opacity = '1';
        }
    }, 50);
}

function fadeOut(element, duration = 300) {
    let opacity = 1;
    const timer = setInterval(() => {
        opacity -= 50 / duration;
        element.style.opacity = opacity;
        if (opacity <= 0) {
            clearInterval(timer);
            element.style.display = 'none';
        }
    }, 50);
}

// Initialize app
document.addEventListener('DOMContentLoaded', function() {
    // Add smooth scroll behavior
    document.documentElement.style.scrollBehavior = 'smooth';
    
    // Add click effects to buttons
    const buttons = document.querySelectorAll('.btn');
    buttons.forEach(button => {
        button.addEventListener('click', function() {
            this.style.transform = 'scale(0.98)';
            setTimeout(() => {
                this.style.transform = '';
            }, 150);
        });
    });
    
    // Auto-focus first input
    const firstInput = document.querySelector('input[type="text"], input[type="password"], select');
    if (firstInput) {
        firstInput.focus();
    }
});