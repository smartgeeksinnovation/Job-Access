/*
===============================================
JOB-ACCESS - DASHBOARD JAVASCRIPT
Smart-Geeks-Innovation 2025
Scripts pour le tableau de bord utilisateur
===============================================
*/

class DashboardManager {
    constructor() {
        this.user = null;
        this.stats = {};
        this.notifications = [];
        this.posts = [];
        this.chart = null;
        this.init();
    }

    init() {
        this.loadUserData();
        this.loadStats();
        this.loadNotifications();
        this.loadFeed();
        this.bindEvents();
        this.initChart();
        this.startAutoRefresh();
    }

    bindEvents() {
        // Navigation
        $('.nav-link').on('click', (e) => {
            const target = $(e.currentTarget).attr('href');
            if (target.startsWith('#')) {
                e.preventDefault();
                this.showSection(target.substring(1));
            }
        });

        // Actions sur les posts
        $(document).on('click', '.post-action[data-action="like"]', (e) => {
            e.preventDefault();
            this.toggleLike($(e.currentTarget));
        });

        $(document).on('click', '.post-action[data-action="comment"]', (e) => {
            e.preventDefault();
            this.showComments($(e.currentTarget));
        });

        $(document).on('click', '.post-action[data-action="share"]', (e) => {
            e.preventDefault();
            this.sharePost($(e.currentTarget));
        });

        // Nouveau post
        $('#newPostForm').on('submit', (e) => {
            e.preventDefault();
            this.createPost();
        });

        // Upload d'avatar
        $('#avatarInput').on('change', (e) => {
            this.handleAvatarUpload(e.target.files[0]);
        });

        // Recherche
        $('#searchInput').on('input', (e) => {
            this.handleSearch($(e.target).val());
        });

        // Notifications
        $(document).on('click', '.notification-item', (e) => {
            this.markNotificationAsRead($(e.currentTarget));
        });

        // Actions utilisateur
        $(document).on('click', '.user-action', (e) => {
            e.preventDefault();
            const action = $(e.currentTarget).data('action');
            const userId = $(e.currentTarget).data('user-id');
            this.handleUserAction(action, userId);
        });

        // Modals
        $('#upgradeModal').on('show.bs.modal', () => {
            this.loadPremiumPlans();
        });

        // Filtres du feed
        $('.feed-filter').on('click', (e) => {
            e.preventDefault();
            const filter = $(e.currentTarget).data('filter');
            this.filterFeed(filter);
        });
    }

    async loadUserData() {
        try {
            const response = await this.makeRequest('../../backend/api/profile/get.php');
            if (response.success) {
                this.user = response.data;
                this.updateUserDisplay();
            }
        } catch (error) {
            console.error('Erreur lors du chargement des données utilisateur:', error);
        }
    }

    async loadStats() {
        try {
            const response = await this.makeRequest('../../backend/api/dashboard/stats.php');
            if (response.success) {
                this.stats = response.data;
                this.updateStatsDisplay();
            }
        } catch (error) {
            console.error('Erreur lors du chargement des statistiques:', error);
        }
    }

    async loadNotifications() {
        try {
            const response = await this.makeRequest('../../backend/api/notifications/index.php');
            if (response.success) {
                this.notifications = response.data;
                this.updateNotificationsDisplay();
            }
        } catch (error) {
            console.error('Erreur lors du chargement des notifications:', error);
        }
    }

    async loadFeed() {
        try {
            const response = await this.makeRequest('../../backend/api/feed/index.php');
            if (response.success) {
                this.posts = response.data;
                this.updateFeedDisplay();
            }
        } catch (error) {
            console.error('Erreur lors du chargement du feed:', error);
        }
    }

    updateUserDisplay() {
        if (!this.user) return;

        $('.user-name').text(`${this.user.first_name} ${this.user.last_name}`);
        $('.user-title').text(this.user.job_title || 'Utilisateur');
        $('.user-avatar').attr('src', this.user.avatar || '../images/placeholder.svg');
        $('.user-location').text(this.user.city || 'Cameroun');

        // Mettre à jour les statistiques utilisateur
        $('#profileViews').text(this.user.profile_views || 0);
        $('#connections').text(this.user.connections_count || 0);
        $('#posts').text(this.user.posts_count || 0);

        // Badge premium
        if (this.user.is_premium) {
            $('.premium-badge').show();
        } else {
            $('.premium-badge').hide();
        }
    }

    updateStatsDisplay() {
        if (!this.stats) return;

        $('#totalViews').text(this.stats.total_views || 0);
        $('#totalConnections').text(this.stats.total_connections || 0);
        $('#totalMessages').text(this.stats.total_messages || 0);
        $('#totalApplications').text(this.stats.total_applications || 0);

        // Mettre à jour le graphique
        if (this.chart && this.stats.activity_data) {
            this.updateChart(this.stats.activity_data);
        }
    }

    updateNotificationsDisplay() {
        const container = $('#notificationsDropdown');
        const badge = $('.notification-badge');
        
        if (this.notifications.length === 0) {
            container.html('<div class="p-3 text-center text-muted">Aucune notification</div>');
            badge.hide();
            return;
        }

        const unreadCount = this.notifications.filter(n => !n.is_read).length;
        if (unreadCount > 0) {
            badge.text(unreadCount).show();
        } else {
            badge.hide();
        }

        let html = '';
        this.notifications.slice(0, 10).forEach(notification => {
            html += this.renderNotification(notification);
        });

        container.html(html);
    }

    renderNotification(notification) {
        const iconClass = this.getNotificationIcon(notification.type);
        const timeAgo = this.timeAgo(notification.created_at);
        const unreadClass = notification.is_read ? '' : 'unread';

        return `
            <a href="#" class="notification-item ${unreadClass}" data-id="${notification.id}">
                <div class="notification-icon bg-${notification.type}">
                    <i class="fas ${iconClass}"></i>
                </div>
                <div class="notification-content">
                    <h6>${notification.title}</h6>
                    <p>${notification.message}</p>
                    <small class="notification-time">${timeAgo}</small>
                </div>
            </a>
        `;
    }

    updateFeedDisplay() {
        const container = $('#feedContainer');
        
        if (this.posts.length === 0) {
            container.html('<div class="text-center p-4"><p class="text-muted">Aucune publication pour le moment</p></div>');
            return;
        }

        let html = '';
        this.posts.forEach(post => {
            html += this.renderPost(post);
        });

        container.html(html);
    }

    renderPost(post) {
        const timeAgo = this.timeAgo(post.created_at);
        const avatar = post.user_avatar || '../images/placeholder.svg';
        const likeClass = post.user_liked ? 'text-primary' : 'text-muted';
        
        return `
            <div class="post-card" data-id="${post.id}">
                <div class="post-header">
                    <img src="${avatar}" alt="${post.user_name}" class="post-avatar">
                    <div class="post-author">
                        <h6>${post.user_name}</h6>
                        <small class="text-muted">${post.user_title} • ${timeAgo}</small>
                    </div>
                </div>
                <div class="post-content">
                    <p>${post.content}</p>
                    ${post.image ? `<img src="${post.image}" class="img-fluid rounded mb-2" alt="Post image">` : ''}
                </div>
                <div class="post-actions">
                    <a href="#" class="post-action ${likeClass}" data-action="like" data-post-id="${post.id}">
                        <i class="fas fa-heart"></i>
                        <span>${post.likes_count || 0}</span>
                    </a>
                    <a href="#" class="post-action text-muted" data-action="comment" data-post-id="${post.id}">
                        <i class="fas fa-comment"></i>
                        <span>${post.comments_count || 0}</span>
                    </a>
                    <a href="#" class="post-action text-muted" data-action="share" data-post-id="${post.id}">
                        <i class="fas fa-share"></i>
                        <span>Partager</span>
                    </a>
                </div>
            </div>
        `;
    }

    async createPost() {
        const content = $('#postContent').val().trim();
        const image = $('#postImage')[0].files[0];

        if (!content && !image) {
            this.showAlert('warning', 'Veuillez saisir du contenu ou ajouter une image');
            return;
        }

        try {
            const formData = new FormData();
            formData.append('content', content);
            if (image) {
                formData.append('image', image);
            }

            const response = await fetch('../../backend/api/posts/create.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();
            
            if (result.success) {
                $('#postContent').val('');
                $('#postImage').val('');
                $('#newPostModal').modal('hide');
                this.showAlert('success', 'Publication créée avec succès');
                this.loadFeed(); // Recharger le feed
            } else {
                this.showAlert('danger', result.message || 'Erreur lors de la création');
            }
        } catch (error) {
            this.showAlert('danger', 'Erreur lors de la création de la publication');
        }
    }

    async toggleLike(button) {
        const postId = button.data('post-id');
        
        try {
            const response = await this.makeRequest('../../backend/api/posts/like.php', {
                post_id: postId
            });

            if (response.success) {
                const countSpan = button.find('span');
                const currentCount = parseInt(countSpan.text()) || 0;
                
                if (response.data.liked) {
                    button.removeClass('text-muted').addClass('text-primary');
                    countSpan.text(currentCount + 1);
                } else {
                    button.removeClass('text-primary').addClass('text-muted');
                    countSpan.text(Math.max(0, currentCount - 1));
                }
            }
        } catch (error) {
            console.error('Erreur lors du like:', error);
        }
    }

    async handleAvatarUpload(file) {
        if (!file) return;

        // Vérifications
        if (file.size > 5 * 1024 * 1024) {
            this.showAlert('danger', 'L\'image ne doit pas dépasser 5MB');
            return;
        }

        if (!file.type.startsWith('image/')) {
            this.showAlert('danger', 'Veuillez sélectionner une image');
            return;
        }

        try {
            const formData = new FormData();
            formData.append('avatar', file);

            const response = await fetch('../../backend/api/upload/avatar.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();
            
            if (result.success) {
                $('.user-avatar').attr('src', result.data.avatar_url);
                this.showAlert('success', 'Avatar mis à jour avec succès');
            } else {
                this.showAlert('danger', result.message || 'Erreur lors du téléchargement');
            }
        } catch (error) {
            this.showAlert('danger', 'Erreur lors du téléchargement de l\'avatar');
        }
    }

    initChart() {
        const ctx = document.getElementById('activityChart');
        if (!ctx) return;

        this.chart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'],
                datasets: [{
                    label: 'Vues du profil',
                    data: [12, 19, 3, 5, 2, 3, 9],
                    borderColor: 'rgb(13, 110, 253)',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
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
                        grid: {
                            display: false
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }

    updateChart(data) {
        if (!this.chart || !data) return;

        this.chart.data.datasets[0].data = data.values;
        this.chart.data.labels = data.labels;
        this.chart.update();
    }

    async markNotificationAsRead(notificationItem) {
        const notificationId = notificationItem.data('id');
        
        try {
            await this.makeRequest('../../backend/api/notifications/mark-read.php', {
                notification_id: notificationId
            });

            notificationItem.removeClass('unread');
            this.updateNotificationBadge();
        } catch (error) {
            console.error('Erreur lors du marquage de la notification:', error);
        }
    }

    updateNotificationBadge() {
        const unreadCount = this.notifications.filter(n => !n.is_read).length;
        const badge = $('.notification-badge');
        
        if (unreadCount > 0) {
            badge.text(unreadCount).show();
        } else {
            badge.hide();
        }
    }

    startAutoRefresh() {
        // Actualiser les notifications toutes les 30 secondes
        setInterval(() => {
            this.loadNotifications();
        }, 30000);

        // Actualiser les stats toutes les 5 minutes
        setInterval(() => {
            this.loadStats();
        }, 300000);
    }

    async makeRequest(url, data = null) {
        const options = {
            method: data ? 'POST' : 'GET',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        };

        if (data) {
            options.body = JSON.stringify(data);
        }

        const response = await fetch(url, options);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        return await response.json();
    }

    showAlert(type, message) {
        const alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show position-fixed" 
                 style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        $('body').append(alertHtml);
        
        setTimeout(() => {
            $('.alert').alert('close');
        }, 5000);
    }

    getNotificationIcon(type) {
        const icons = {
            'message': 'fa-envelope',
            'like': 'fa-heart',
            'comment': 'fa-comment',
            'connection': 'fa-user-plus',
            'job': 'fa-briefcase',
            'system': 'fa-bell'
        };
        return icons[type] || 'fa-bell';
    }

    timeAgo(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diffInSeconds = Math.floor((now - date) / 1000);

        if (diffInSeconds < 60) return 'À l\'instant';
        if (diffInSeconds < 3600) return `${Math.floor(diffInSeconds / 60)}m`;
        if (diffInSeconds < 86400) return `${Math.floor(diffInSeconds / 3600)}h`;
        if (diffInSeconds < 2592000) return `${Math.floor(diffInSeconds / 86400)}j`;
        
        return date.toLocaleDateString('fr-FR');
    }
}

// Initialisation
$(document).ready(() => {
    window.dashboardManager = new DashboardManager();
});

// Fonctions utilitaires globales
window.DashboardUtils = {
    formatNumber: (num) => {
        if (num >= 1000000) {
            return (num / 1000000).toFixed(1) + 'M';
        } else if (num >= 1000) {
            return (num / 1000).toFixed(1) + 'K';
        }
        return num.toString();
    },

    truncateText: (text, maxLength) => {
        if (text.length <= maxLength) return text;
        return text.substring(0, maxLength) + '...';
    },

    validateImageFile: (file) => {
        const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        const maxSize = 5 * 1024 * 1024; // 5MB

        if (!validTypes.includes(file.type)) {
            return { valid: false, message: 'Format d\'image non supporté' };
        }

        if (file.size > maxSize) {
            return { valid: false, message: 'L\'image ne doit pas dépasser 5MB' };
        }

        return { valid: true };
    }
};
