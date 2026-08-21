// assets/js/admin.js

// Admin Dashboard JavaScript

// DOM Ready
document.addEventListener('DOMContentLoaded', function() {
    initAdmin();
    initCharts();
    initDataTables();
    initFormValidation();
    initNotifications();
    initFileUploads();
});

// Initialize Admin Functions
function initAdmin() {
    // Auto-hide alerts after 5 seconds
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(alert => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        });
    }, 5000);
    
    // Initialize tooltips
    initTooltips();
    
    // Initialize date pickers
    initDatePickers();
    
    // Initialize search functionality
    initSearch();
    
    // Initialize bulk actions
    initBulkActions();
}

// Initialize Charts
function initCharts() {
    // Initialize any Chart.js charts
    if (typeof Chart !== 'undefined') {
        initDashboardCharts();
    }
}

// Dashboard Charts
function initDashboardCharts() {
    // Test Activity Chart
    const activityCtx = document.getElementById('activityChart');
    if (activityCtx) {
        new Chart(activityCtx, {
            type: 'bar',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Tests Taken',
                    data: [12, 19, 8, 15, 12, 17, 9],
                    backgroundColor: '#3b82f6',
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 5
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
    
    // Performance Chart
    const performanceCtx = document.getElementById('performanceChart');
    if (performanceCtx) {
        new Chart(performanceCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Average Score',
                    data: [65, 70, 68, 72, 75, 78],
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            callback: function(value) {
                                return value + '%';
                            }
                        }
                    }
                }
            }
        });
    }
}

// Initialize Data Tables
function initDataTables() {
    // Simple data table initialization
    const tables = document.querySelectorAll('.data-table');
    tables.forEach(table => {
        // Add sorting functionality
        const headers = table.querySelectorAll('th[data-sort]');
        headers.forEach(header => {
            header.style.cursor = 'pointer';
            header.addEventListener('click', function() {
                sortTable(table, this.cellIndex, this.getAttribute('data-sort'));
            });
        });
        
        // Add search functionality if search input exists
        const searchInput = table.previousElementSibling?.querySelector('input[type="search"]');
        if (searchInput) {
            searchInput.addEventListener('input', function(e) {
                filterTable(table, e.target.value);
            });
        }
    });
}

function sortTable(table, columnIndex, type = 'string') {
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    
    rows.sort((a, b) => {
        const aValue = a.cells[columnIndex].textContent.trim();
        const bValue = b.cells[columnIndex].textContent.trim();
        
        if (type === 'number') {
            return parseFloat(aValue) - parseFloat(bValue);
        } else if (type === 'date') {
            return new Date(aValue) - new Date(bValue);
        } else {
            return aValue.localeCompare(bValue);
        }
    });
    
    // Clear and re-append sorted rows
    tbody.innerHTML = '';
    rows.forEach(row => tbody.appendChild(row));
}

function filterTable(table, searchTerm) {
    const tbody = table.querySelector('tbody');
    const rows = tbody.querySelectorAll('tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm.toLowerCase()) ? '' : 'none';
    });
}

// Initialize Form Validation
function initFormValidation() {
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
                showToast('Please fix the errors in the form', 'error');
            }
        });
    });
}

function validateForm(form) {
    let isValid = true;
    
    // Required fields
    const requiredFields = form.querySelectorAll('[required]');
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            markInvalid(field, 'This field is required');
            isValid = false;
        } else {
            markValid(field);
        }
    });
    
    // Email validation
    const emailFields = form.querySelectorAll('input[type="email"]');
    emailFields.forEach(field => {
        if (field.value && !isValidEmail(field.value)) {
            markInvalid(field, 'Please enter a valid email address');
            isValid = false;
        }
    });
    
    // Password confirmation
    const password = form.querySelector('input[name="password"]');
    const confirmPassword = form.querySelector('input[name="confirm_password"]');
    if (password && confirmPassword && password.value !== confirmPassword.value) {
        markInvalid(confirmPassword, 'Passwords do not match');
        isValid = false;
    }
    
    return isValid;
}

function markInvalid(field, message) {
    field.classList.add('invalid');
    let error = field.nextElementSibling;
    if (!error || !error.classList.contains('error-message')) {
        error = document.createElement('div');
        error.className = 'error-message';
        error.style.color = '#ef4444';
        error.style.fontSize = '14px';
        error.style.marginTop = '5px';
        field.parentNode.insertBefore(error, field.nextSibling);
    }
    error.textContent = message;
    error.style.display = 'block';
}

function markValid(field) {
    field.classList.remove('invalid');
    field.classList.add('valid');
    const error = field.nextElementSibling;
    if (error && error.classList.contains('error-message')) {
        error.style.display = 'none';
    }
}

function isValidEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// Initialize Notifications
function initNotifications() {
    // Check for new notifications
    checkNotifications();
    
    // Setup notification polling
    setInterval(checkNotifications, 30000); // Check every 30 seconds
}

function checkNotifications() {
    // This would make an AJAX call to check for new notifications
    // For now, we'll just show a demo notification
    // fetch('api/notifications.php')
    //     .then(response => response.json())
    //     .then(notifications => {
    //         updateNotificationBadge(notifications.length);
    //     });
}

function updateNotificationBadge(count) {
    const badge = document.querySelector('.notification-badge');
    if (badge) {
        badge.textContent = count;
        badge.style.display = count > 0 ? 'flex' : 'none';
    }
}

// Initialize File Uploads
function initFileUploads() {
    const fileUploads = document.querySelectorAll('.file-upload');
    fileUploads.forEach(upload => {
        const input = upload.querySelector('input[type="file"]');
        const label = upload.querySelector('.file-label');
        
        if (input && label) {
            input.addEventListener('change', function() {
                if (this.files.length > 0) {
                    label.textContent = this.files[0].name;
                    label.style.color = '#10b981';
                } else {
                    label.textContent = 'Choose file...';
                    label.style.color = '#6b7280';
                }
            });
            
            // Drag and drop
            upload.addEventListener('dragover', (e) => {
                e.preventDefault();
                upload.classList.add('dragover');
            });
            
            upload.addEventListener('dragleave', () => {
                upload.classList.remove('dragover');
            });
            
            upload.addEventListener('drop', (e) => {
                e.preventDefault();
                upload.classList.remove('dragover');
                
                if (e.dataTransfer.files.length) {
                    input.files = e.dataTransfer.files;
                    input.dispatchEvent(new Event('change'));
                }
            });
        }
    });
}

// Initialize Tooltips
function initTooltips() {
    const tooltips = document.querySelectorAll('[data-tooltip]');
    tooltips.forEach(element => {
        element.addEventListener('mouseenter', showTooltip);
        element.addEventListener('mouseleave', hideTooltip);
    });
}

function showTooltip(event) {
    const tooltipText = event.target.getAttribute('data-tooltip');
    const tooltip = document.createElement('div');
    tooltip.className = 'tooltip';
    tooltip.textContent = tooltipText;
    
    const rect = event.target.getBoundingClientRect();
    tooltip.style.position = 'fixed';
    tooltip.style.left = (rect.left + window.scrollX) + 'px';
    tooltip.style.top = (rect.top + window.scrollY - 35) + 'px';
    tooltip.style.zIndex = '10000';
    
    document.body.appendChild(tooltip);
}

function hideTooltip() {
    const tooltip = document.querySelector('.tooltip');
    if (tooltip) {
        tooltip.remove();
    }
}

// Initialize Date Pickers
function initDatePickers() {
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(input => {
        // Set default dates if not set
        if (!input.value) {
            if (input.name.includes('from')) {
                // Set to 30 days ago
                const date = new Date();
                date.setDate(date.getDate() - 30);
                input.value = date.toISOString().split('T')[0];
            } else if (input.name.includes('to')) {
                // Set to today
                input.value = new Date().toISOString().split('T')[0];
            }
        }
    });
}

// Initialize Search
function initSearch() {
    const searchInputs = document.querySelectorAll('input[type="search"]');
    searchInputs.forEach(input => {
        input.addEventListener('keyup', debounce(function(e) {
            if (e.key === 'Enter' || this.value.length >= 3) {
                performSearch(this.value, this.dataset.searchType);
            }
        }, 300));
    });
}

function performSearch(query, type) {
    // This would make an AJAX call to search
    // For now, we'll just filter tables
    const tables = document.querySelectorAll('.data-table');
    tables.forEach(table => filterTable(table, query));
}

// Initialize Bulk Actions
function initBulkActions() {
    const selectAll = document.getElementById('select-all');
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.item-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    }
}

// Toast Notifications
function showToast(message, type = 'info', duration = 5000) {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <i class="fas fa-${getToastIcon(type)}"></i>
        <div>${message}</div>
        <button class="toast-close" onclick="this.parentElement.remove()">&times;</button>
    `;
    
    const container = document.querySelector('.toast-container') || createToastContainer();
    container.appendChild(toast);
    
    if (duration > 0) {
        setTimeout(() => {
            if (toast.parentNode) {
                toast.remove();
            }
        }, duration);
    }
}

function getToastIcon(type) {
    const icons = {
        'success': 'check-circle',
        'error': 'exclamation-circle',
        'warning': 'exclamation-triangle',
        'info': 'info-circle'
    };
    return icons[type] || 'info-circle';
}

function createToastContainer() {
    const container = document.createElement('div');
    container.className = 'toast-container';
    document.body.appendChild(container);
    return container;
}

// Debounce function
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

// Throttle function
function throttle(func, limit) {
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
}

// Confirmation Dialogs
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

// Load More Functionality
function loadMore(containerId, url, params = {}) {
    const container = document.getElementById(containerId);
    const loader = document.createElement('div');
    loader.className = 'loading-overlay';
    loader.innerHTML = '<div class="loading-spinner"></div>';
    container.appendChild(loader);
    
    // This would make an AJAX call to load more data
    // fetch(url, params)
    //     .then(response => response.json())
    //     .then(data => {
    //         loader.remove();
    //         // Append new data to container
    //     })
    //     .catch(error => {
    //         loader.remove();
    //         showToast('Error loading more data', 'error');
    //     });
}

// Export Data
function exportData(format, endpoint) {
    showToast(`Exporting data as ${format}...`, 'info');
    
    // This would trigger a download
    // window.location.href = `${endpoint}?format=${format}`;
}

// Print Functionality
function printPage() {
    window.print();
}

// Theme Toggle (Light/Dark)
function toggleTheme() {
    const currentTheme = document.documentElement.getAttribute('data-theme');
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    
    document.documentElement.setAttribute('data-theme', newTheme);
    localStorage.setItem('admin-theme', newTheme);
    
    showToast(`Switched to ${newTheme} theme`, 'success');
}

// Initialize theme from localStorage
const savedTheme = localStorage.getItem('admin-theme');
if (savedTheme) {
    document.documentElement.setAttribute('data-theme', savedTheme);
}

// Sidebar Toggle for Mobile
function toggleSidebar() {
    const sidebar = document.querySelector('.admin-sidebar');
    sidebar.classList.toggle('collapsed');
}

// User Status Toggle
function toggleUserStatus(userId, currentStatus) {
    const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
    
    fetch(`api/toggle-user-status.php?id=${userId}&status=${newStatus}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast(`User status updated to ${newStatus}`, 'success');
                // Update UI
                const statusElement = document.querySelector(`[data-user-id="${userId}"] .user-status`);
                if (statusElement) {
                    statusElement.textContent = newStatus;
                    statusElement.className = `user-status status-${newStatus}`;
                }
            } else {
                showToast('Error updating user status', 'error');
            }
        });
}

// Question Status Toggle
function toggleQuestionStatus(questionId, currentStatus) {
    fetch(`api/toggle-question-status.php?id=${questionId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const newStatus = data.new_status;
                showToast(`Question ${newStatus === 1 ? 'activated' : 'deactivated'}`, 'success');
                
                // Update UI
                const statusElement = document.querySelector(`[data-question-id="${questionId}"] .question-status`);
                if (statusElement) {
                    statusElement.textContent = newStatus === 1 ? 'Active' : 'Inactive';
                    statusElement.className = `question-status status-${newStatus === 1 ? 'active' : 'inactive'}`;
                }
            } else {
                showToast('Error updating question status', 'error');
            }
        });
}

// Bulk Delete
function bulkDelete(items, type) {
    if (!items.length) {
        showToast('Please select items to delete', 'warning');
        return;
    }
    
    if (confirm(`Delete ${items.length} ${type}(s)? This action cannot be undone.`)) {
        fetch('api/bulk-delete.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                type: type,
                items: items
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast(`${data.deleted} ${type}(s) deleted successfully`, 'success');
                // Refresh the page or remove items from DOM
                location.reload();
            } else {
                showToast('Error deleting items', 'error');
            }
        });
    }
}

// CSV Export
function exportToCSV(data, filename) {
    if (!data.length) {
        showToast('No data to export', 'warning');
        return;
    }
    
    const headers = Object.keys(data[0]);
    const csvRows = [];
    
    // Add headers
    csvRows.push(headers.join(','));
    
    // Add data rows
    for (const row of data) {
        const values = headers.map(header => {
            const value = row[header];
            // Escape quotes and wrap in quotes if contains commas
            const escaped = ('' + value).replace(/"/g, '""');
            return /[,"\n]/.test(escaped) ? `"${escaped}"` : escaped;
        });
        csvRows.push(values.join(','));
    }
    
    const csvString = csvRows.join('\n');
    const blob = new Blob([csvString], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    
    a.href = url;
    a.download = filename || 'export.csv';
    a.click();
    window.URL.revokeObjectURL(url);
    
    showToast('CSV exported successfully', 'success');
}

// Image Preview
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    const file = input.files[0];
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    } else {
        preview.style.display = 'none';
    }
}

// Rich Text Editor
function initRichTextEditor(selector) {
    const textareas = document.querySelectorAll(selector);
    textareas.forEach(textarea => {
        // Simple rich text functionality
        // In production, use a proper rich text editor like Quill or TinyMCE
        textarea.addEventListener('keydown', function(e) {
            // Ctrl+B for bold
            if (e.ctrlKey && e.key === 'b') {
                e.preventDefault();
                insertText(this, '**', '**');
            }
            // Ctrl+I for italic
            if (e.ctrlKey && e.key === 'i') {
                e.preventDefault();
                insertText(this, '*', '*');
            }
        });
    });
}

function insertText(textarea, before, after) {
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const selectedText = textarea.value.substring(start, end);
    
    textarea.value = 
        textarea.value.substring(0, start) +
        before + selectedText + after +
        textarea.value.substring(end);
    
    // Restore cursor position
    textarea.selectionStart = start + before.length;
    textarea.selectionEnd = end + before.length;
    textarea.focus();
}

// Auto-save Forms
function initAutoSave(formId, endpoint) {
    const form = document.getElementById(formId);
    if (!form) return;
    
    const inputs = form.querySelectorAll('input, textarea, select');
    let saveTimeout;
    
    inputs.forEach(input => {
        input.addEventListener('input', debounce(function() {
            saveForm(form, endpoint);
        }, 2000));
    });
}

function saveForm(form, endpoint) {
    const formData = new FormData(form);
    
    // Show saving indicator
    showToast('Saving...', 'info', 1000);
    
    fetch(endpoint, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Changes saved', 'success');
        }
    })
    .catch(error => {
        showToast('Error saving changes', 'error');
    });
}

// Session Timer
function initSessionTimer(timeout = 1800) { // 30 minutes default
    let timeLeft = timeout;
    
    const timer = setInterval(() => {
        timeLeft--;
        
        // Show warning at 5 minutes
        if (timeLeft === 300) {
            showToast('Session will expire in 5 minutes', 'warning', 10000);
        }
        
        // Logout at 0
        if (timeLeft <= 0) {
            clearInterval(timer);
            showToast('Session expired. Please log in again.', 'error');
            setTimeout(() => {
                window.location.href = 'logout.php';
            }, 2000);
        }
    }, 1000);
    
    // Reset timer on user activity
    document.addEventListener('mousemove', resetTimer);
    document.addEventListener('keypress', resetTimer);
    
    function resetTimer() {
        timeLeft = timeout;
    }
}

// Initialize session timer on admin pages
if (document.querySelector('.admin-container')) {
    initSessionTimer(1800); // 30 minutes
}