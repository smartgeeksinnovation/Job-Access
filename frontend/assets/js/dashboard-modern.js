// Modern Dashboard JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Initialize dashboard
    initializeDashboard();
    loadUserData();
    loadDashboardStats();
    initializeChart();
    loadFeed();
    loadSuggestions();
    loadRecommendedJobs();
    setupEventListeners();
});

// Dashboard initialization
function initializeDashboard() {
    // Add loading states
    showLoadingStates();
    
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Check if user is premium
    checkPremiumStatus();
}

// Load user data
function loadUserData() {
    fetch('../../backend/api/dashboard/user-info.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateUserInfo(data.user);
            }
        })
        .catch(error => {
            console.error('Error loading user data:', error);
        });
}

// Update user information in UI
function updateUserInfo(user) {
    const elements = {
        userName: document.getElementById('userName'),
        dropdownUserName: document.getElementById('dropdownUserName'),
        dropdownUserType: document.getElementById('dropdownUserType'),
        profileName: document.getElementById('profileName'),
        profileTitle: document.getElementById('profileTitle'),
        profileLocation: document.getElementById('profileLocation'),
        welcomeUserName: document.getElementById('welcomeUserName'),
        postCreatorName: document.getElementById('postCreatorName')
    };
    
    Object.keys(elements).forEach(key => {
        if (elements[key]) {
            switch(key) {
                case 'userName':
                case 'dropdownUserName':
                case 'profileName':
                case 'postCreatorName':
                    elements[key].textContent = `${user.first_name} ${user.last_name}`;
                    break;
                case 'welcomeUserName':
                    elements[key].textContent = user.first_name;
                    break;
                case 'dropdownUserType':
                    elements[key].textContent = getUserTypeLabel(user.account_type);
                    break;
                case 'profileTitle':
                    elements[key].textContent = user.job_title || getUserTypeLabel(user.account_type);
                    break;
                case 'profileLocation':
                    elements[key].textContent = user.location || 'Cameroun';
                    break;
            }
        }
    });
    
    // Update avatars
    if (user.avatar) {
        const avatars = document.querySelectorAll('.user-avatar, .profile-avatar, .create-post-avatar, .post-creator-avatar');
        avatars.forEach(avatar => {
            avatar.src = user.avatar;
        });
    }
    
    // Show premium status
    if (user.is_premium) {
        document.getElementById('premiumStatus')?.classList.remove('d-none');
        document.getElementById('premiumUpgrade')?.classList.add('d-none');
    } else {
        document.getElementById('premiumUpgrade')?.classList.remove('d-none');
    }
}

// Get user type label
function getUserTypeLabel(type) {
    const labels = {
        'job_seeker': 'Chercheur d\'emploi',
        'freelancer': 'Freelance',
        'company': 'Entreprise'
    };
    return labels[type] || 'Utilisateur';
}

// Load dashboard statistics
function loadDashboardStats() {
    fetch('../../backend/api/dashboard/stats.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateStatsUI(data.stats);
                animateCounters();
            }
        })
        .catch(error => {
            console.error('Error loading stats:', error);
            // Show default values
            updateStatsUI({
                profile_views: 245,
                applications: 8,
                messages: 12,
                connections: 89
            });
            animateCounters();
        });
}

// Update statistics in UI
function updateStatsUI(stats) {
    const statElements = {
        dashboardViews: stats.profile_views || 0,
        profileViewsCount: stats.profile_views || 0,
        dashboardApplications: stats.applications || 0,
        dashboardMessages: stats.messages || 0,
        dashboardConnections: stats.connections || 0,
        connectionsCount: stats.connections || 0
    };
    
    Object.keys(statElements).forEach(id => {
        const element = document.getElementById(id);
        if (element) {
            element.textContent = statElements[id];
        }
    });
    
    // Update notification badges
    document.getElementById('messagesBadge').textContent = stats.unread_messages || 0;
    document.getElementById('notificationsBadge').textContent = stats.unread_notifications || 0;
}

// Animate counters
function animateCounters() {
    const counters = document.querySelectorAll('.stat-number');
    
    counters.forEach(counter => {
        const target = parseInt(counter.textContent);
        let current = 0;
        const increment = target / 50;
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                counter.textContent = target;
                clearInterval(timer);
            } else {
                counter.textContent = Math.floor(current);
            }
        }, 20);
    });
}

// Initialize activity chart
function initializeChart() {
    const ctx = document.getElementById('activityChart');
    if (!ctx) return;
    
    // Sample data - replace with real data from API
    const chartData = {
        labels: ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'],
        datasets: [{
            label: 'Vues du profil',
            data: [12, 19, 3, 5, 2, 3, 9],
            borderColor: '#667eea',
            backgroundColor: 'rgba(102, 126, 234, 0.1)',
            tension: 0.4,
            fill: true
        }, {
            label: 'Candidatures',
            data: [2, 3, 1, 4, 1, 2, 3],
            borderColor: '#10b981',
            backgroundColor: 'rgba(16, 185, 129, 0.1)',
            tension: 0.4,
            fill: true
        }]
    };
    
    new Chart(ctx, {
        type: 'line',
        data: chartData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        padding: 20
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0,0,0,0.05)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            },
            elements: {
                point: {
                    radius: 4,
                    hoverRadius: 6
                }
            }
        }
    });
}

// Load feed posts
function loadFeed() {
    // Simulate loading delay
    setTimeout(() => {
        const feedContainer = document.getElementById('feedContainer');
        if (feedContainer) {
            feedContainer.innerHTML = `
                <div class="feed-post card-modern mb-3">
                    <div class="post-header">
                        <img src="../images/default-avatar.png" alt="Avatar" class="post-avatar">
                        <div class="post-info">
                            <h6 class="post-author">Marie Kamga</h6>
                            <small class="post-time">Il y a 2 heures</small>
                        </div>
                        <div class="post-actions">
                            <button class="btn-post-action" title="Plus d'options">
                                <i class="fas fa-ellipsis-h"></i>
                            </button>
                        </div>
                    </div>
                    <div class="post-content">
                        <p>Très heureuse d'annoncer que j'ai rejoint l'équipe de TechCorp Cameroun en tant que Designer UX/UI ! Merci à tous ceux qui m'ont soutenue dans cette démarche. 🎉</p>
                    </div>
                    <div class="post-footer">
                        <button class="btn-post-reaction">
                            <i class="fas fa-heart"></i>
                            <span>24</span>
                        </button>
                        <button class="btn-post-reaction">
                            <i class="fas fa-comment"></i>
                            <span>8</span>
                        </button>
                        <button class="btn-post-reaction">
                            <i class="fas fa-share"></i>
                            <span>3</span>
                        </button>
                    </div>
                </div>
                
                <div class="feed-post card-modern mb-3">
                    <div class="post-header">
                        <img src="../images/default-avatar.png" alt="Avatar" class="post-avatar">
                        <div class="post-info">
                            <h6 class="post-author">TechCorp Cameroun</h6>
                            <small class="post-time">Il y a 4 heures</small>
                        </div>
                    </div>
                    <div class="post-content">
                        <p>🚀 Nous recrutons ! Poste de Développeur Full Stack disponible dans notre équipe à Yaoundé. Expérience requise : 3+ ans en React/Node.js</p>
                        <div class="job-preview">
                            <div class="job-preview-content">
                                <h6>Développeur Full Stack</h6>
                                <p>TechCorp Cameroun • Yaoundé • CDI</p>
                                <span class="salary-range">800,000 - 1,200,000 FCFA/mois</span>
                            </div>
                            <button class="btn btn-primary btn-sm">Postuler</button>
                        </div>
                    </div>
                    <div class="post-footer">
                        <button class="btn-post-reaction">
                            <i class="fas fa-heart"></i>
                            <span>45</span>
                        </button>
                        <button class="btn-post-reaction">
                            <i class="fas fa-comment"></i>
                            <span>12</span>
                        </button>
                        <button class="btn-post-reaction">
                            <i class="fas fa-share"></i>
                            <span>8</span>
                        </button>
                    </div>
                </div>
            `;
        }
    }, 1000);
}

// Load connection suggestions
function loadSuggestions() {
    // This would normally fetch from API
    // For now, the suggestions are already in the HTML
}

// Load recommended jobs
function loadRecommendedJobs() {
    // This would normally fetch from API
    // For now, the jobs are already in the HTML
}

// Setup event listeners
function setupEventListeners() {
    // Mobile menu toggle
    const mobileToggle = document.querySelector('.mobile-menu-toggle');
    if (mobileToggle) {
        mobileToggle.addEventListener('click', function() {
            this.classList.toggle('active');
        });
    }
    
    // Search functionality
    const searchInput = document.querySelector('.search-input');
    if (searchInput) {
        searchInput.addEventListener('input', debounce(handleSearch, 300));
    }
    
    // Feed filters
    const filterBtns = document.querySelectorAll('.filter-btn');
    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            filterFeed(this.dataset.filter);
        });
    });
    
    // Post form submission
    const postForm = document.getElementById('newPostForm');
    if (postForm) {
        postForm.addEventListener('submit', handlePostSubmission);
    }
    
    // File upload
    const fileInput = document.getElementById('postFiles');
    const uploadArea = document.getElementById('fileUploadArea');
    
    if (fileInput && uploadArea) {
        uploadArea.addEventListener('click', () => fileInput.click());
        uploadArea.addEventListener('dragover', handleDragOver);
        uploadArea.addEventListener('drop', handleFileDrop);
        fileInput.addEventListener('change', handleFileSelect);
    }
    
    // Logout functionality
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', handleLogout);
    }
    
    // Mark all notifications as read
    const markAllReadBtn = document.getElementById('markAllRead');
    if (markAllReadBtn) {
        markAllReadBtn.addEventListener('click', markAllNotificationsRead);
    }
    
    // Profile actions
    const editProfileBtn = document.getElementById('editProfileBtn');
    if (editProfileBtn) {
        editProfileBtn.addEventListener('click', () => {
            window.location.href = 'profile.html';
        });
    }
    
    // Quick action buttons
    setupQuickActions();
}

// Setup quick action buttons
function setupQuickActions() {
    const actions = {
        searchJobsBtn: () => window.location.href = 'jobs.html',
        networkBtn: () => window.location.href = 'network.html',
        messagesBtn: () => window.location.href = 'messages.html'
    };
    
    Object.keys(actions).forEach(id => {
        const btn = document.getElementById(id);
        if (btn) {
            btn.addEventListener('click', actions[id]);
        }
    });
}

// Handle search
function handleSearch(event) {
    const query = event.target.value.trim();
    if (query.length > 2) {
        // Perform search - would integrate with backend API
        console.log('Searching for:', query);
        // showSearchResults(query);
    }
}

// Filter feed
function filterFeed(filter) {
    const posts = document.querySelectorAll('.feed-post');
    posts.forEach(post => {
        if (filter === 'all') {
            post.style.display = 'block';
        } else {
            // Filter logic based on post type
            const postType = post.dataset.type || 'general';
            post.style.display = postType === filter ? 'block' : 'none';
        }
    });
}

// Handle post submission
function handlePostSubmission(event) {
    event.preventDefault();
    
    const formData = new FormData(event.target);
    const content = document.getElementById('postContent').value.trim();
    
    if (!content) {
        alert('Veuillez saisir du contenu pour votre publication.');
        return;
    }
    
    // Show loading
    const submitBtn = event.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Publication...';
    submitBtn.disabled = true;
    
    // Submit to backend
    fetch('../../backend/api/posts/create.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Close modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('newPostModal'));
            modal.hide();
            
            // Reset form
            event.target.reset();
            
            // Refresh feed
            loadFeed();
            
            // Show success message
            showNotification('Publication créée avec succès !', 'success');
        } else {
            alert(data.message || 'Erreur lors de la création de la publication.');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Une erreur est survenue. Veuillez réessayer.');
    })
    .finally(() => {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
}

// File handling
function handleDragOver(event) {
    event.preventDefault();
    event.currentTarget.classList.add('dragover');
}

function handleFileDrop(event) {
    event.preventDefault();
    event.currentTarget.classList.remove('dragover');
    
    const files = event.dataTransfer.files;
    handleFiles(files);
}

function handleFileSelect(event) {
    const files = event.target.files;
    handleFiles(files);
}

function handleFiles(files) {
    const uploadedFilesContainer = document.getElementById('uploadedFiles');
    uploadedFilesContainer.innerHTML = '';
    
    Array.from(files).forEach(file => {
        if (file.size > 10 * 1024 * 1024) { // 10MB limit
            alert(`Le fichier ${file.name} est trop volumineux (max 10MB).`);
            return;
        }
        
        const fileItem = document.createElement('div');
        fileItem.className = 'uploaded-file-item';
        fileItem.innerHTML = `
            <div class="file-info">
                <i class="fas fa-file"></i>
                <span>${file.name}</span>
                <small>(${formatFileSize(file.size)})</small>
            </div>
            <button type="button" class="btn-remove-file" onclick="removeFile(this)">
                <i class="fas fa-times"></i>
            </button>
        `;
        uploadedFilesContainer.appendChild(fileItem);
    });
}

// Remove uploaded file
function removeFile(button) {
    button.closest('.uploaded-file-item').remove();
}

// Format file size
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

// Handle logout
function handleLogout() {
    if (confirm('Êtes-vous sûr de vouloir vous déconnecter ?')) {
        fetch('../../backend/api/auth/logout.php', {
            method: 'POST'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.href = 'index.html';
            }
        })
        .catch(error => {
            console.error('Logout error:', error);
            // Force redirect even if API fails
            window.location.href = 'index.html';
        });
    }
}

// Mark all notifications as read
function markAllNotificationsRead() {
    fetch('../../backend/api/notifications/mark-all-read.php', {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update UI
            document.querySelectorAll('.notification-item.unread').forEach(item => {
                item.classList.remove('unread');
            });
            document.getElementById('notificationsBadge').textContent = '0';
        }
    })
    .catch(error => {
        console.error('Error marking notifications as read:', error);
    });
}

// Check premium status
function checkPremiumStatus() {
    // This would check with backend API
    // For demo, randomly show/hide premium upgrade
    const isPremium = Math.random() > 0.7; // 30% chance of being premium for demo
    
    if (isPremium) {
        document.getElementById('premiumStatus')?.classList.remove('d-none');
        document.getElementById('premiumUpgrade')?.classList.add('d-none');
    } else {
        document.getElementById('premiumUpgrade')?.classList.remove('d-none');
    }
}

// Show loading states
function showLoadingStates() {
    // Add skeleton loading to various sections
    const loadingElements = [
        { selector: '#suggestionsContainer', type: 'suggestions' },
        { selector: '#jobsContainer', type: 'jobs' }
    ];
    
    loadingElements.forEach(item => {
        const element = document.querySelector(item.selector);
        if (element && item.type === 'suggestions') {
            element.innerHTML = `
                <div class="loading-skeleton">
                    <div class="skeleton-avatar"></div>
                    <div class="skeleton-content">
                        <div class="skeleton-line"></div>
                        <div class="skeleton-line short"></div>
                    </div>
                </div>
            `;
        }
    });
}

// Show notification
function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification-toast ${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'info-circle'} me-2"></i>
            ${message}
        </div>
        <button class="notification-close" onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    // Add to page
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
}

// Utility functions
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

// Real-time updates (WebSocket simulation)
function startRealTimeUpdates() {
    // Simulate real-time updates every 30 seconds
    setInterval(() => {
        // Update notification count
        const currentCount = parseInt(document.getElementById('notificationsBadge').textContent);
        if (Math.random() > 0.8) { // 20% chance of new notification
            document.getElementById('notificationsBadge').textContent = currentCount + 1;
        }
        
        // Update message count
        const messageCount = parseInt(document.getElementById('messagesBadge').textContent);
        if (Math.random() > 0.9) { // 10% chance of new message
            document.getElementById('messagesBadge').textContent = messageCount + 1;
        }
    }, 30000);
}

// Start real-time updates
startRealTimeUpdates();
