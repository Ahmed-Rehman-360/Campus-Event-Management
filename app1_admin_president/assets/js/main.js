/**
 * Main JavaScript File
 * Campus Event Management System
 */

// ============================================
// Document Ready
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    initializeSidebar();
    initializeConfirmModal();
    initializeFormValidation();
    loadNotifications();
});

// ============================================
// Sidebar Toggle (Mobile)
// ============================================
function initializeSidebar() {
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            sidebar?.classList.add('show');
            sidebarOverlay?.classList.add('show');
        });
    }

    if (sidebarClose) {
        sidebarClose.addEventListener('click', closeSidebar);
    }

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', closeSidebar);
    }

    function closeSidebar() {
        sidebar?.classList.remove('show');
        sidebarOverlay?.classList.remove('show');
    }

    // Close sidebar on window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 991) {
            closeSidebar();
        }
    });
}

// ============================================
// Confirmation Modal
// ============================================
let confirmCallback = null;

function initializeConfirmModal() {
    const confirmModalBtn = document.getElementById('confirmModalBtn');
    
    if (confirmModalBtn) {
        confirmModalBtn.addEventListener('click', function() {
            if (confirmCallback && typeof confirmCallback === 'function') {
                confirmCallback();
            }
            const modal = bootstrap.Modal.getInstance(document.getElementById('confirmModal'));
            modal?.hide();
        });
    }
}

function showConfirmModal(title, message, callback, btnText = 'Confirm', btnClass = 'btn-danger') {
    const modal = new bootstrap.Modal(document.getElementById('confirmModal'));
    const modalTitle = document.getElementById('confirmModalTitle');
    const modalMessage = document.getElementById('confirmModalMessage');
    const modalBtn = document.getElementById('confirmModalBtn');

    if (modalTitle) modalTitle.textContent = title;
    if (modalMessage) modalMessage.textContent = message;
    if (modalBtn) {
        modalBtn.textContent = btnText;
        modalBtn.className = `btn ${btnClass}`;
    }

    confirmCallback = callback;
    modal.show();
}

// ============================================
// Toast Notifications
// ============================================
function showToast(title, message, type = 'success') {
    const toastContainer = document.getElementById('toastContainer');
    
    const toastId = 'toast_' + Date.now();
    const iconMap = {
        'success': 'fa-check-circle',
        'danger': 'fa-exclamation-circle',
        'warning': 'fa-exclamation-triangle',
        'info': 'fa-info-circle'
    };
    
    const bgClass = `bg-${type}`;
    const icon = iconMap[type] || 'fa-info-circle';
    
    const toastHTML = `
        <div id="${toastId}" class="toast align-items-center ${bgClass} text-white border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="fas ${icon} me-2"></i>
                    <strong>${title}:</strong> ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    `;
    
    toastContainer.insertAdjacentHTML('beforeend', toastHTML);
    
    const toastElement = document.getElementById(toastId);
    const toast = new bootstrap.Toast(toastElement, {
        autohide: true,
        delay: 5000
    });
    
    toast.show();
    
    // Remove toast from DOM after it's hidden
    toastElement.addEventListener('hidden.bs.toast', function() {
        toastElement.remove();
    });
}

// ============================================
// Loading Overlay
// ============================================
function showLoading() {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) {
        overlay.classList.add('show');
    }
}

function hideLoading() {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) {
        overlay.classList.remove('show');
    }
}

// ============================================
// Load Notifications
// ============================================
function loadNotifications() {
    const notificationList = document.getElementById('notificationList');
    
    if (!notificationList) return;

    fetch('ajax/get_notifications.php?limit=5')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (data.notifications.length === 0) {
                    notificationList.innerHTML = `
                        <li class="text-center py-3 text-muted">
                            <i class="fas fa-inbox mb-2 d-block"></i>
                            No notifications
                        </li>
                    `;
                } else {
                    notificationList.innerHTML = data.notifications.map(notif => `
                        <li class="notification-item ${notif.is_read === '0' ? 'unread' : ''}" onclick="markAsRead(${notif.notification_id})">
                            <div class="d-flex gap-3">
                                <div class="notification-icon bg-${getNotificationColor(notif.title)}">
                                    <i class="fas ${getNotificationIcon(notif.title)}"></i>
                                </div>
                                <div class="notification-content">
                                    <div class="notification-title">${escapeHtml(notif.title)}</div>
                                    <div class="notification-message">${escapeHtml(notif.message)}</div>
                                    <div class="notification-time">${formatTimeAgo(notif.created_at)}</div>
                                </div>
                            </div>
                        </li>
                    `).join('');
                }
            }
        })
        .catch(error => {
            console.error('Error loading notifications:', error);
            notificationList.innerHTML = `
                <li class="text-center py-3 text-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    Failed to load notifications
                </li>
            `;
        });
}

function markAsRead(notificationId) {
    fetch('ajax/mark_notification_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ notification_id: notificationId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            loadNotifications();
            updateNotificationBadge();
        }
    });
}

function updateNotificationBadge() {
    fetch('ajax/get_unread_count.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const badges = document.querySelectorAll('.notification-badge');
                badges.forEach(badge => {
                    if (data.count > 0) {
                        badge.textContent = data.count > 9 ? '9+' : data.count;
                        badge.style.display = 'inline-block';
                    } else {
                        badge.style.display = 'none';
                    }
                });
            }
        });
}

function getNotificationIcon(title) {
    const lowerTitle = title.toLowerCase();
    if (lowerTitle.includes('event')) return 'fa-calendar-alt';
    if (lowerTitle.includes('duty')) return 'fa-tasks';
    if (lowerTitle.includes('approved')) return 'fa-check-circle';
    if (lowerTitle.includes('rejected')) return 'fa-times-circle';
    if (lowerTitle.includes('winner')) return 'fa-trophy';
    if (lowerTitle.includes('member')) return 'fa-user';
    return 'fa-bell';
}

function getNotificationColor(title) {
    const lowerTitle = title.toLowerCase();
    if (lowerTitle.includes('approved')) return 'success';
    if (lowerTitle.includes('rejected')) return 'danger';
    if (lowerTitle.includes('pending')) return 'warning';
    if (lowerTitle.includes('winner')) return 'warning';
    return 'info';
}

// ============================================
// Form Validation
// ============================================
function initializeFormValidation() {
    // Bootstrap form validation
    const forms = document.querySelectorAll('.needs-validation');
    
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });

    // Custom validation for password confirmation
    const passwordInputs = document.querySelectorAll('input[name="password"]');
    const confirmPasswordInputs = document.querySelectorAll('input[name="confirm_password"]');
    
    if (passwordInputs.length && confirmPasswordInputs.length) {
        confirmPasswordInputs.forEach((confirmInput, index) => {
            confirmInput.addEventListener('input', function() {
                const passwordInput = passwordInputs[index];
                if (this.value !== passwordInput.value) {
                    this.setCustomValidity('Passwords do not match');
                } else {
                    this.setCustomValidity('');
                }
            });
        });
    }
}

// ============================================
// AJAX Helper Functions
// ============================================
function sendAjaxRequest(url, method, data, successCallback, errorCallback) {
    showLoading();
    
    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json',
        }
    };
    
    if (method !== 'GET' && data) {
        options.body = JSON.stringify(data);
    }
    
    fetch(url, options)
        .then(response => response.json())
        .then(data => {
            hideLoading();
            if (successCallback) successCallback(data);
        })
        .catch(error => {
            hideLoading();
            console.error('Error:', error);
            if (errorCallback) {
                errorCallback(error);
            } else {
                showToast('Error', 'An error occurred. Please try again.', 'danger');
            }
        });
}

// ============================================
// Utility Functions
// ============================================
function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}

function formatTimeAgo(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const seconds = Math.floor((now - date) / 1000);
    
    const intervals = {
        year: 31536000,
        month: 2592000,
        week: 604800,
        day: 86400,
        hour: 3600,
        minute: 60
    };
    
    for (const [unit, secondsInUnit] of Object.entries(intervals)) {
        const interval = Math.floor(seconds / secondsInUnit);
        if (interval >= 1) {
            return interval === 1 ? `1 ${unit} ago` : `${interval} ${unit}s ago`;
        }
    }
    
    return 'Just now';
}

function formatDate(dateString) {
    const date = new Date(dateString);
    const options = { year: 'numeric', month: 'short', day: 'numeric' };
    return date.toLocaleDateString('en-US', options);
}

function formatDateTime(dateString) {
    const date = new Date(dateString);
    const dateOptions = { year: 'numeric', month: 'short', day: 'numeric' };
    const timeOptions = { hour: '2-digit', minute: '2-digit' };
    return date.toLocaleDateString('en-US', dateOptions) + ', ' + date.toLocaleTimeString('en-US', timeOptions);
}

function formatTime(timeString) {
    const [hours, minutes] = timeString.split(':');
    const hour = parseInt(hours);
    const ampm = hour >= 12 ? 'PM' : 'AM';
    const displayHour = hour > 12 ? hour - 12 : (hour === 0 ? 12 : hour);
    return `${displayHour}:${minutes} ${ampm}`;
}

// ============================================
// File Upload Preview
// ============================================
function setupFileUploadPreview(inputId, previewId) {
    const input = document.getElementById(inputId);
    const preview = document.getElementById(previewId);
    
    if (!input || !preview) return;
    
    input.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (!file) return;
        
        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.innerHTML = `<img src="${e.target.result}" class="img-fluid rounded" alt="Preview">`;
            };
            reader.readAsDataURL(file);
        } else {
            preview.innerHTML = `<i class="fas fa-file fa-3x text-primary"></i><p class="mt-2">${file.name}</p>`;
        }
    });
}

// ============================================
// Data Tables Helper
// ============================================
function initializeDataTable(tableId, options = {}) {
    const defaultOptions = {
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        order: [[0, 'asc']],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search...",
            lengthMenu: "Show _MENU_ entries",
            info: "Showing _START_ to _END_ of _TOTAL_ entries",
            infoEmpty: "No entries available",
            infoFiltered: "(filtered from _MAX_ total entries)",
            zeroRecords: "No matching records found",
            paginate: {
                first: '<i class="fas fa-angle-double-left"></i>',
                last: '<i class="fas fa-angle-double-right"></i>',
                next: '<i class="fas fa-angle-right"></i>',
                previous: '<i class="fas fa-angle-left"></i>'
            }
        },
        ...options
    };
    
    if (typeof $.fn.DataTable !== 'undefined') {
        return $(`#${tableId}`).DataTable(defaultOptions);
    }
}

// ============================================
// Debounce Function
// ============================================
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// ============================================
// Copy to Clipboard
// ============================================
function copyToClipboard(text) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(() => {
            showToast('Copied', 'Text copied to clipboard', 'success');
        }).catch(err => {
            console.error('Failed to copy:', err);
            showToast('Error', 'Failed to copy text', 'danger');
        });
    } else {
        // Fallback for older browsers
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.select();
        try {
            document.execCommand('copy');
            showToast('Copied', 'Text copied to clipboard', 'success');
        } catch (err) {
            console.error('Failed to copy:', err);
            showToast('Error', 'Failed to copy text', 'danger');
        }
        document.body.removeChild(textarea);
    }
}

// ============================================
// Print Helper
// ============================================
function printElement(elementId) {
    const element = document.getElementById(elementId);
    if (!element) return;
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
        <head>
            <title>Print</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
            <style>
                @media print {
                    body { padding: 20px; }
                    .no-print { display: none !important; }
                }
            </style>
        </head>
        <body>
            ${element.innerHTML}
        </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.onload = function() {
        printWindow.print();
        printWindow.close();
    };
}

// ============================================
// Export to CSV
// ============================================
function exportTableToCSV(tableId, filename = 'export.csv') {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    const rows = table.querySelectorAll('tr');
    const csv = [];
    
    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        const rowData = Array.from(cols).map(col => {
            let text = col.textContent.trim();
            // Escape quotes
            text = text.replace(/"/g, '""');
            return `"${text}"`;
        });
        csv.push(rowData.join(','));
    });
    
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    
    link.setAttribute('href', url);
    link.setAttribute('download', filename);
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// ============================================
// Refresh Notification Count Every Minute
// ============================================
setInterval(() => {
    updateNotificationBadge();
}, 60000); // 1 minute