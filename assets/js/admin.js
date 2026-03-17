// Luxury Salon Management System - Admin Dashboard JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Sidebar Toggle for Mobile
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.querySelector('.main-content');
    
    if (sidebarToggle && sidebar && mainContent) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
            this.classList.toggle('active');
            
            // Save preference to localStorage
            const isCollapsed = sidebar.classList.contains('collapsed');
            localStorage.setItem('sidebarCollapsed', isCollapsed);
        });
        
        // Load sidebar state from localStorage
        const sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        if (sidebarCollapsed) {
            sidebar.classList.add('collapsed');
            mainContent.classList.add('expanded');
            if (sidebarToggle) sidebarToggle.classList.add('active');
        }
    }
    
    // Chart Initialization
    initializeCharts();
    
    // Data Tables Enhancement
    enhanceDataTables();
    
    // Form Validation for Admin Pages
    initAdminFormValidation();
    
    // Modal Handling
    initAdminModals();
    
    // Real-time Updates (for appointments, etc.)
    initRealTimeUpdates();
    
    // Export Functionality
    initExportButtons();
    
    // Search and Filter Enhancement
    initSearchFilters();
});

// Chart Initialization
function initializeCharts() {
    // Revenue Chart
    const revenueChart = document.getElementById('revenueChart');
    if (revenueChart) {
        const ctx = revenueChart.getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'Revenue',
                    data: [8500, 9200, 10100, 9800, 11500, 12500, 13200, 12800, 14100, 15200, 14800, 16500],
                    borderColor: '#8A6FDF',
                    backgroundColor: 'rgba(138, 111, 223, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }
    
    // Service Popularity Chart
    const serviceChart = document.getElementById('serviceChart');
    if (serviceChart) {
        const ctx = serviceChart.getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Hair Services', 'Spa & Wellness', 'Nail Services', 'Makeup', 'Other'],
                datasets: [{
                    data: [35, 25, 20, 15, 5],
                    backgroundColor: [
                        '#8A6FDF',
                        '#FF8A8C',
                        '#FFD166',
                        '#4facfe',
                        '#43e97b'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                }
            }
        });
    }
    
    // Stylist Performance Chart
    const stylistChart = document.getElementById('stylistChart');
    if (stylistChart) {
        const ctx = stylistChart.getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Sarah J.', 'Michael C.', 'Emma R.', 'David L.', 'Jessica M.'],
                datasets: [{
                    label: 'Appointments',
                    data: [145, 128, 132, 118, 105],
                    backgroundColor: '#8A6FDF'
                }, {
                    label: 'Revenue ($)',
                    data: [15200, 13500, 13800, 12400, 11000],
                    backgroundColor: '#FF8A8C'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                if (this.datasetIndex === 1) {
                                    return '$' + value.toLocaleString();
                                }
                                return value;
                            }
                        }
                    }
                }
            }
        });
    }
}

// Data Tables Enhancement
function enhanceDataTables() {
    const tables = document.querySelectorAll('.data-table');
    
    tables.forEach(table => {
        // Add sorting functionality
        const headers = table.querySelectorAll('th[data-sort]');
        headers.forEach(header => {
            header.style.cursor = 'pointer';
            header.addEventListener('click', function() {
                const column = this.dataset.sort;
                const direction = this.dataset.sortDirection === 'asc' ? 'desc' : 'asc';
                sortTable(table, column, direction);
                
                // Update sort indicator
                headers.forEach(h => {
                    h.classList.remove('sort-asc', 'sort-desc');
                    delete h.dataset.sortDirection;
                });
                this.classList.add(`sort-${direction}`);
                this.dataset.sortDirection = direction;
            });
        });
        
        // Add row selection
        const selectAll = table.querySelector('th .select-all');
        if (selectAll) {
            selectAll.addEventListener('change', function() {
                const checkboxes = table.querySelectorAll('td input[type="checkbox"]');
                checkboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                    checkbox.closest('tr').classList.toggle('selected', this.checked);
                });
            });
            
            // Individual row selection
            table.querySelectorAll('td input[type="checkbox"]').forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    this.closest('tr').classList.toggle('selected', this.checked);
                    
                    // Update select all checkbox
                    const allChecked = Array.from(table.querySelectorAll('td input[type="checkbox"]'))
                        .every(cb => cb.checked);
                    selectAll.checked = allChecked;
                });
            });
        }
    });
}

function sortTable(table, column, direction) {
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    
    rows.sort((a, b) => {
        const aValue = a.querySelector(`td:nth-child(${getColumnIndex(table, column)})`).textContent.trim();
        const bValue = b.querySelector(`td:nth-child(${getColumnIndex(table, column)})`).textContent.trim();
        
        // Try to parse as number
        const aNum = parseFloat(aValue.replace(/[^0-9.-]+/g, ''));
        const bNum = parseFloat(bValue.replace(/[^0-9.-]+/g, ''));
        
        if (!isNaN(aNum) && !isNaN(bNum)) {
            return direction === 'asc' ? aNum - bNum : bNum - aNum;
        }
        
        // Otherwise sort as string
        return direction === 'asc' 
            ? aValue.localeCompare(bValue)
            : bValue.localeCompare(aValue);
    });
    
    // Reorder rows
    rows.forEach(row => tbody.appendChild(row));
}

function getColumnIndex(table, columnName) {
    const headers = table.querySelectorAll('th');
    for (let i = 0; i < headers.length; i++) {
        if (headers[i].dataset.sort === columnName) {
            return i + 1;
        }
    }
    return 1;
}

// Admin Form Validation
function initAdminFormValidation() {
    const forms = document.querySelectorAll('form[data-validate]');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            const requiredFields = this.querySelectorAll('[required]');
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    showFieldError(field, 'This field is required');
                } else {
                    clearFieldError(field);
                    
                    // Email validation
                    if (field.type === 'email' && !isValidEmail(field.value)) {
                        isValid = false;
                        showFieldError(field, 'Please enter a valid email address');
                    }
                    
                    // Password validation
                    if (field.type === 'password' && field.value.length < 6) {
                        isValid = false;
                        showFieldError(field, 'Password must be at least 6 characters');
                    }
                    
                    // Number validation
                    if (field.type === 'number' && field.min && parseFloat(field.value) < parseFloat(field.min)) {
                        isValid = false;
                        showFieldError(field, `Minimum value is ${field.min}`);
                    }
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                // Scroll to first error
                const firstError = this.querySelector('.error');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        });
    });
}

function showFieldError(field, message) {
    field.classList.add('error');
    
    let errorElement = field.nextElementSibling;
    if (!errorElement || !errorElement.classList.contains('error-message')) {
        errorElement = document.createElement('div');
        errorElement.className = 'error-message';
        field.parentNode.appendChild(errorElement);
    }
    
    errorElement.textContent = message;
    errorElement.style.display = 'block';
}

function clearFieldError(field) {
    field.classList.remove('error');
    const errorElement = field.nextElementSibling;
    if (errorElement && errorElement.classList.contains('error-message')) {
        errorElement.style.display = 'none';
    }
}

function isValidEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// Admin Modals
function initAdminModals() {
    // Open modal buttons
    document.querySelectorAll('[data-modal-target]').forEach(button => {
        button.addEventListener('click', function() {
            const modalId = this.dataset.modalTarget;
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
        });
    });
    
    // Close modal buttons
    document.querySelectorAll('.modal-close, .modal-overlay').forEach(button => {
        button.addEventListener('click', function() {
            const modal = this.closest('.modal') || document.querySelector('.modal[style*="display: flex"]');
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });
    });
    
    // Close with Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const openModal = document.querySelector('.modal[style*="display: flex"]');
            if (openModal) {
                openModal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        }
    });
    
    // Modal form handling
    document.querySelectorAll('.modal form').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Simulate AJAX submission
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            submitBtn.disabled = true;
            
            // Simulate API call
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                
                // Close modal and show success message
                const modal = this.closest('.modal');
                if (modal) {
                    modal.style.display = 'none';
                    document.body.style.overflow = 'auto';
                }
                
                // Show success toast
                showToast('Operation completed successfully!', 'success');
                
                // Refresh page or update data
                if (this.dataset.refresh) {
                    setTimeout(() => location.reload(), 1500);
                }
            }, 1500);
        });
    });
}

// Real-time Updates
function initRealTimeUpdates() {
    // Check for real-time update sections
    const updateSections = document.querySelectorAll('[data-update-interval]');
    
    updateSections.forEach(section => {
        const interval = parseInt(section.dataset.updateInterval) || 30000; // 30 seconds default
        
        setInterval(() => {
            updateSectionData(section);
        }, interval);
    });
}

async function updateSectionData(section) {
    const endpoint = section.dataset.updateEndpoint;
    if (!endpoint) return;
    
    try {
        const response = await fetch(endpoint, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        
        if (response.ok) {
            const data = await response.json();
            updateSectionContent(section, data);
        }
    } catch (error) {
        console.error('Update failed:', error);
    }
}

function updateSectionContent(section, data) {
    // Update based on section type
    if (section.classList.contains('appointments-list')) {
        updateAppointmentsList(section, data);
    } else if (section.classList.contains('stats-cards')) {
        updateStatsCards(section, data);
    }
}

function updateAppointmentsList(section, data) {
    // Implementation for updating appointments list
    // This would typically involve replacing the table body content
}

function updateStatsCards(section, data) {
    // Implementation for updating stats cards
    // Animate number changes
    section.querySelectorAll('.stat-number').forEach((element, index) => {
        if (data[index]) {
            animateCounter(element, data[index]);
        }
    });
}

function animateCounter(element, newValue) {
    const oldValue = parseInt(element.textContent.replace(/[^0-9]/g, ''));
    const duration = 1000;
    const startTime = Date.now();
    
    function update() {
        const elapsed = Date.now() - startTime;
        const progress = Math.min(elapsed / duration, 1);
        
        const currentValue = Math.floor(oldValue + (newValue - oldValue) * progress);
        element.textContent = currentValue.toLocaleString();
        
        if (progress < 1) {
            requestAnimationFrame(update);
        }
    }
    
    update();
}

// Export Functionality
function initExportButtons() {
    document.querySelectorAll('[data-export]').forEach(button => {
        button.addEventListener('click', function() {
            const format = this.dataset.export;
            const data = getExportData(this);
            
            switch (format) {
                case 'csv':
                    exportToCSV(data);
                    break;
                case 'pdf':
                    exportToPDF(data);
                    break;
                case 'excel':
                    exportToExcel(data);
                    break;
            }
        });
    });
}

function getExportData(button) {
    const table = button.closest('.table-container')?.querySelector('table');
    if (table) {
        const headers = Array.from(table.querySelectorAll('th')).map(th => th.textContent.trim());
        const rows = Array.from(table.querySelectorAll('tbody tr')).map(row => {
            return Array.from(row.querySelectorAll('td')).map(td => td.textContent.trim());
        });
        
        return { headers, rows };
    }
    
    // Return default data if no table found
    return {
        headers: ['Data', 'Values'],
        rows: [['No data available', '']]
    };
}

function exportToCSV(data) {
    const csvContent = [
        data.headers.join(','),
        ...data.rows.map(row => row.join(','))
    ].join('\n');
    
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `export-${new Date().toISOString().split('T')[0]}.csv`;
    link.click();
    
    showToast('CSV exported successfully!', 'success');
}

function exportToPDF(data) {
    // In a real implementation, you would use a PDF library like jsPDF
    // For now, we'll simulate the export
    showToast('PDF export would be generated here. In production, implement with jsPDF.', 'info');
}

function exportToExcel(data) {
    // In a real implementation, you would use a library like SheetJS
    showToast('Excel export would be generated here. In production, implement with SheetJS.', 'info');
}

// Search and Filter Enhancement
function initSearchFilters() {
    const searchInputs = document.querySelectorAll('[data-search]');
    
    searchInputs.forEach(input => {
        const debouncedSearch = debounce(() => {
            performSearch(input);
        }, 300);
        
        input.addEventListener('input', debouncedSearch);
        
        // Clear search button
        const clearBtn = input.nextElementSibling?.classList.contains('clear-search') 
            ? input.nextElementSibling 
            : null;
        
        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                input.value = '';
                performSearch(input);
                input.focus();
            });
            
            // Show/hide clear button based on input
            input.addEventListener('input', () => {
                clearBtn.style.display = input.value ? 'block' : 'none';
            });
        }
    });
    
    // Advanced filters
    const filterToggles = document.querySelectorAll('[data-filter-toggle]');
    filterToggles.forEach(toggle => {
        toggle.addEventListener('click', function() {
            const filterPanel = document.getElementById(this.dataset.filterToggle);
            if (filterPanel) {
                filterPanel.classList.toggle('show');
                this.classList.toggle('active');
            }
        });
    });
}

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

async function performSearch(input) {
    const searchTerm = input.value.trim();
    const target = input.dataset.search;
    const resultsContainer = document.getElementById(target);
    
    if (!resultsContainer) return;
    
    // Show loading state
    resultsContainer.innerHTML = '<div class="loading">Searching...</div>';
    
    try {
        const response = await fetch(input.dataset.searchEndpoint || window.location.href, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: `search=${encodeURIComponent(searchTerm)}`
        });
        
        if (response.ok) {
            const html = await response.text();
            resultsContainer.innerHTML = html;
        }
    } catch (error) {
        resultsContainer.innerHTML = '<div class="error">Search failed. Please try again.</div>';
    }
}

// Toast Notification (same as main.js but for admin)
function showToast(message, type = 'success', duration = 3000) {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <div class="toast-content">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        </div>
        <button class="toast-close">&times;</button>
    `;
    
    document.body.appendChild(toast);
    
    // Add styles if not already present
    if (!document.querySelector('#toast-styles')) {
        const styles = document.createElement('style');
        styles.id = 'toast-styles';
        styles.textContent = `
            .toast {
                position: fixed;
                top: 20px;
                right: 20px;
                background: white;
                border-radius: 8px;
                padding: 1rem 1.5rem;
                box-shadow: 0 10px 30px rgba(0,0,0,0.1);
                display: flex;
                align-items: center;
                justify-content: space-between;
                min-width: 300px;
                max-width: 400px;
                z-index: 9999;
                transform: translateX(120%);
                transition: transform 0.3s ease;
                border-left: 4px solid #28a745;
            }
            .toast-success { border-left-color: #28a745; }
            .toast-error { border-left-color: #dc3545; }
            .toast-warning { border-left-color: #ffc107; }
            .toast-info { border-left-color: #17a2b8; }
            .toast.show { transform: translateX(0); }
            .toast-content {
                display: flex;
                align-items: center;
                gap: 0.75rem;
            }
            .toast-close {
                background: none;
                border: none;
                font-size: 1.5rem;
                cursor: pointer;
                color: #6c757d;
                margin-left: 1rem;
            }
        `;
        document.head.appendChild(styles);
    }
    
    // Show toast
    setTimeout(() => toast.classList.add('show'), 10);
    
    // Auto-remove
    const autoRemove = setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, duration);
    
    // Close button
    toast.querySelector('.toast-close').addEventListener('click', () => {
        clearTimeout(autoRemove);
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    });
}

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        initializeCharts,
        enhanceDataTables,
        initAdminFormValidation,
        initAdminModals,
        initRealTimeUpdates,
        initExportButtons,
        initSearchFilters,
        showToast
    };
}