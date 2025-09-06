/*
===============================================
JOB-ACCESS - SCRIPTS PRINCIPAUX
Smart-Geeks-Innovation 2025
Scripts JavaScript globaux pour l'application
===============================================
*/

// Configuration globale
window.JobAccess = {
    config: {
        apiBaseUrl: '/backend/api',
        uploadMaxSize: 5 * 1024 * 1024, // 5MB
        supportedImageTypes: ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'],
        pagination: {
            defaultLimit: 10,
            maxLimit: 50
        },
        timeouts: {
            request: 30000, // 30 secondes
            notification: 5000 // 5 secondes
        }
    },
    
    user: null,
    csrfToken: null,
    
    // Initialisation globale
    init() {
        this.loadCSRFToken();
        this.bindGlobalEvents();
        this.initTooltips();
        this.initModals();
        this.checkAuthStatus();
        this.startHeartbeat();
    },
    
    // Charger le token CSRF
    async loadCSRFToken() {
        try {
            const response = await fetch('../../backend/api/security/csrf.php');
            const data = await response.json();
            if (data.success) {
                this.csrfToken = data.token;
            }
        } catch (error) {
            console.error('Erreur lors du chargement du token CSRF:', error);
        }
    },
    
    // Vérifier le statut d'authentification
    async checkAuthStatus() {
        try {
            const response = await this.makeRequest('/auth/check.php');
            if (response.success) {
                this.user = response.data;
                this.updateAuthUI(true);
            } else {
                this.updateAuthUI(false);
            }
        } catch (error) {
            this.updateAuthUI(false);
        }
    },
    
    // Mettre à jour l'interface selon l'état d'authentification
    updateAuthUI(isAuthenticated) {
        if (isAuthenticated) {
            $('.auth-required').show();
            $('.guest-only').hide();
            if (this.user) {
                $('.user-name').text(`${this.user.first_name} ${this.user.last_name}`);
                $('.user-avatar').attr('src', this.user.avatar || '../images/placeholder.svg');
            }
        } else {
            $('.auth-required').hide();
            $('.guest-only').show();
        }
    },
    
    // Événements globaux
    bindGlobalEvents() {
        // Déconnexion
        $(document).on('click', '.logout-btn', (e) => {
            e.preventDefault();
            this.logout();
        });
        
        // Navigation responsive
        $('.navbar-toggler').on('click', () => {
            $('.navbar-collapse').toggleClass('show');
        });
        
        // Fermer les dropdowns en cliquant ailleurs
        $(document).on('click', (e) => {
            if (!$(e.target).closest('.dropdown').length) {
                $('.dropdown-menu').removeClass('show');
            }
        });
        
        // Gestion des formulaires AJAX
        $(document).on('submit', 'form[data-ajax="true"]', (e) => {
            e.preventDefault();
            this.handleAjaxForm($(e.target));
        });
        
        // Upload de fichiers par glisser-déposer
        $(document).on('dragover', '.dropzone', (e) => {
            e.preventDefault();
            $(e.currentTarget).addClass('dragover');
        });
        
        $(document).on('dragleave', '.dropzone', (e) => {
            e.preventDefault();
            $(e.currentTarget).removeClass('dragover');
        });
        
        $(document).on('drop', '.dropzone', (e) => {
            e.preventDefault();
            $(e.currentTarget).removeClass('dragover');
            const files = e.originalEvent.dataTransfer.files;
            this.handleFileUpload(files, $(e.currentTarget));
        });
        
        // Recherche globale
        $('#globalSearch').on('input', this.debounce((e) => {
            this.performGlobalSearch($(e.target).val());
        }, 300));
        
        // Notifications
        $(document).on('click', '.mark-all-read', () => {
            this.markAllNotificationsAsRead();
        });
        
        // Gestion des erreurs globales
        window.addEventListener('unhandledrejection', (event) => {
            console.error('Erreur non gérée:', event.reason);
            this.showAlert('danger', 'Une erreur inattendue s\'est produite');
        });
    },
    
    // Initialiser les tooltips
    initTooltips() {
        if (typeof bootstrap !== 'undefined') {
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map((tooltipTriggerEl) => {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        }
    },
    
    // Initialiser les modals
    initModals() {
        // Auto-focus sur le premier champ des modals
        $('.modal').on('shown.bs.modal', function() {
            $(this).find('input:first').focus();
        });
        
        // Nettoyer les modals à la fermeture
        $('.modal').on('hidden.bs.modal', function() {
            $(this).find('form')[0]?.reset();
            $(this).find('.alert').remove();
        });
    },
    
    // Requête AJAX standardisée
    async makeRequest(endpoint, data = null, options = {}) {
        const url = endpoint.startsWith('http') ? endpoint : this.config.apiBaseUrl + endpoint;
        
        const defaultOptions = {
            method: data ? 'POST' : 'GET',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            timeout: this.config.timeouts.request
        };
        
        if (this.csrfToken) {
            defaultOptions.headers['X-CSRF-Token'] = this.csrfToken;
        }
        
        if (data) {
            defaultOptions.body = JSON.stringify(data);
        }
        
        const finalOptions = { ...defaultOptions, ...options };
        
        try {
            const response = await fetch(url, finalOptions);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const result = await response.json();
            
            // Renouveler le token CSRF si fourni
            if (result.csrf_token) {
                this.csrfToken = result.csrf_token;
            }
            
            return result;
        } catch (error) {
            console.error('Erreur de requête:', error);
            throw error;
        }
    },
    
    // Gestion des formulaires AJAX
    async handleAjaxForm(form) {
        const formData = new FormData(form[0]);
        const endpoint = form.attr('action') || form.data('endpoint');
        
        if (!endpoint) {
            this.showAlert('danger', 'Endpoint non défini pour ce formulaire');
            return;
        }
        
        try {
            this.showLoading(true);
            
            const response = await fetch(this.config.apiBaseUrl + endpoint, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': this.csrfToken
                }
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.showAlert('success', result.message || 'Opération réussie');
                form.trigger('ajax:success', [result]);
            } else {
                this.showAlert('danger', result.message || 'Erreur lors de l\'opération');
                form.trigger('ajax:error', [result]);
            }
        } catch (error) {
            this.showAlert('danger', 'Erreur de connexion');
            form.trigger('ajax:error', [error]);
        } finally {
            this.showLoading(false);
        }
    },
    
    // Upload de fichiers
    async handleFileUpload(files, dropzone) {
        if (!files || files.length === 0) return;
        
        const file = files[0];
        const validation = this.validateFile(file);
        
        if (!validation.valid) {
            this.showAlert('danger', validation.message);
            return;
        }
        
        const endpoint = dropzone.data('endpoint');
        if (!endpoint) {
            this.showAlert('danger', 'Endpoint d\'upload non défini');
            return;
        }
        
        try {
            const formData = new FormData();
            formData.append('file', file);
            
            this.showLoading(true);
            
            const response = await fetch(this.config.apiBaseUrl + endpoint, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': this.csrfToken
                }
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.showAlert('success', 'Fichier téléchargé avec succès');
                dropzone.trigger('upload:success', [result]);
            } else {
                this.showAlert('danger', result.message || 'Erreur lors du téléchargement');
            }
        } catch (error) {
            this.showAlert('danger', 'Erreur lors du téléchargement');
        } finally {
            this.showLoading(false);
        }
    },
    
    // Validation de fichier
    validateFile(file) {
        if (file.size > this.config.uploadMaxSize) {
            return {
                valid: false,
                message: `Le fichier ne doit pas dépasser ${this.formatFileSize(this.config.uploadMaxSize)}`
            };
        }
        
        if (file.type.startsWith('image/') && !this.config.supportedImageTypes.includes(file.type)) {
            return {
                valid: false,
                message: 'Format d\'image non supporté. Utilisez JPG, PNG ou GIF.'
            };
        }
        
        return { valid: true };
    },
    
    // Recherche globale
    async performGlobalSearch(query) {
        if (query.length < 2) {
            $('#searchResults').hide();
            return;
        }
        
        try {
            const response = await this.makeRequest('/search/global.php', { query });
            
            if (response.success) {
                this.displaySearchResults(response.data);
            }
        } catch (error) {
            console.error('Erreur de recherche:', error);
        }
    },
    
    // Afficher les résultats de recherche
    displaySearchResults(results) {
        const container = $('#searchResults');
        container.empty();
        
        if (results.length === 0) {
            container.html('<div class="p-3 text-muted">Aucun résultat trouvé</div>');
        } else {
            results.forEach(result => {
                container.append(this.renderSearchResult(result));
            });
        }
        
        container.show();
    },
    
    // Rendu d'un résultat de recherche
    renderSearchResult(result) {
        return `
            <a href="${result.url}" class="search-result-item">
                <div class="d-flex align-items-center">
                    <img src="${result.avatar || '../images/placeholder.svg'}" 
                         class="search-result-avatar me-3" alt="${result.title}">
                    <div>
                        <div class="search-result-title">${result.title}</div>
                        <small class="search-result-subtitle text-muted">${result.subtitle}</small>
                    </div>
                </div>
            </a>
        `;
    },
    
    // Déconnexion
    async logout() {
        try {
            await this.makeRequest('/auth/logout.php');
            this.user = null;
            this.csrfToken = null;
            window.location.href = '/frontend/login.html';
        } catch (error) {
            console.error('Erreur lors de la déconnexion:', error);
        }
    },
    
    // Marquer toutes les notifications comme lues
    async markAllNotificationsAsRead() {
        try {
            const response = await this.makeRequest('/notifications/mark-all-read.php');
            if (response.success) {
                $('.notification-item').removeClass('unread');
                $('.notification-badge').hide();
                this.showAlert('success', 'Toutes les notifications ont été marquées comme lues');
            }
        } catch (error) {
            this.showAlert('danger', 'Erreur lors du marquage des notifications');
        }
    },
    
    // Heartbeat pour maintenir la session
    startHeartbeat() {
        setInterval(async () => {
            try {
                await this.makeRequest('/auth/heartbeat.php');
            } catch (error) {
                // Session expirée, rediriger vers la connexion
                if (error.status === 401) {
                    window.location.href = '/frontend/login.html';
                }
            }
        }, 300000); // 5 minutes
    },
    
    // Afficher un indicateur de chargement
    showLoading(show) {
        if (show) {
            if (!$('.global-loading').length) {
                $('body').append(`
                    <div class="global-loading position-fixed top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center" 
                         style="background: rgba(0,0,0,0.5); z-index: 9999;">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Chargement...</span>
                        </div>
                    </div>
                `);
            }
        } else {
            $('.global-loading').remove();
        }
    },
    
    // Afficher une alerte
    showAlert(type, message, duration = null) {
        const alertId = 'alert-' + Date.now();
        const alertHtml = `
            <div id="${alertId}" class="alert alert-${type} alert-dismissible fade show position-fixed" 
                 style="top: 20px; right: 20px; z-index: 9999; min-width: 300px; max-width: 500px;" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        $('body').append(alertHtml);
        
        const timeout = duration || this.config.timeouts.notification;
        setTimeout(() => {
            $(`#${alertId}`).alert('close');
        }, timeout);
    },
    
    // Utilitaires
    debounce(func, wait) {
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
    
    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    },
    
    formatNumber(num) {
        if (num >= 1000000) {
            return (num / 1000000).toFixed(1) + 'M';
        } else if (num >= 1000) {
            return (num / 1000).toFixed(1) + 'K';
        }
        return num.toString();
    },
    
    timeAgo(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diffInSeconds = Math.floor((now - date) / 1000);

        if (diffInSeconds < 60) return 'À l\'instant';
        if (diffInSeconds < 3600) return `${Math.floor(diffInSeconds / 60)}m`;
        if (diffInSeconds < 86400) return `${Math.floor(diffInSeconds / 3600)}h`;
        if (diffInSeconds < 2592000) return `${Math.floor(diffInSeconds / 86400)}j`;
        
        return date.toLocaleDateString('fr-FR');
    },
    
    // Validation côté client
    validateEmail(email) {
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email);
    },
    
    validatePhone(phone) {
        // Format camerounais: +237XXXXXXXXX ou 6XXXXXXXX
        const regex = /^(\+237|237)?[6-9]\d{8}$/;
        return regex.test(phone.replace(/\s/g, ''));
    },
    
    // Gestion des cookies
    setCookie(name, value, days = 30) {
        const expires = new Date();
        expires.setTime(expires.getTime() + (days * 24 * 60 * 60 * 1000));
        document.cookie = `${name}=${value};expires=${expires.toUTCString()};path=/`;
    },
    
    getCookie(name) {
        const nameEQ = name + "=";
        const ca = document.cookie.split(';');
        for (let i = 0; i < ca.length; i++) {
            let c = ca[i];
            while (c.charAt(0) === ' ') c = c.substring(1, c.length);
            if (c.indexOf(nameEQ) === 0) return c.substring(nameEQ.length, c.length);
        }
        return null;
    },
    
    deleteCookie(name) {
        document.cookie = `${name}=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;`;
    }
};

// Initialisation au chargement de la page
$(document).ready(() => {
    window.JobAccess.init();
});

// Fonctions globales pour la compatibilité
window.showAlert = (type, message) => window.JobAccess.showAlert(type, message);
window.showLoading = (show) => window.JobAccess.showLoading(show);
window.makeRequest = (endpoint, data, options) => window.JobAccess.makeRequest(endpoint, data, options);

// Gestion des erreurs JavaScript globales
window.onerror = function(msg, url, lineNo, columnNo, error) {
    console.error('Erreur JavaScript:', {
        message: msg,
        source: url,
        line: lineNo,
        column: columnNo,
        error: error
    });
    
    // En mode développement, afficher l'erreur
    if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
        window.JobAccess.showAlert('danger', `Erreur JS: ${msg}`);
    }
    
    return false;
};

// Service Worker pour le cache (optionnel)
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js')
            .then((registration) => {
                console.log('SW registered: ', registration);
            })
            .catch((registrationError) => {
                console.log('SW registration failed: ', registrationError);
            });
    });
}
