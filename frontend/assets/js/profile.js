/*
===============================================
JOB-ACCESS - PROFIL JAVASCRIPT
Smart-Geeks-Innovation 2025
Scripts pour la page de profil utilisateur
===============================================
*/

class ProfileManager {
    constructor() {
        this.user = null;
        this.experiences = [];
        this.skills = [];
        this.portfolio = [];
        this.isEditing = false;
        this.init();
    }

    init() {
        this.loadProfile();
        this.bindEvents();
        this.initCharacterCounters();
        this.updateProfileCompletion();
    }

    bindEvents() {
        // Onglets
        $('.profile-tabs .nav-link').on('click', (e) => {
            e.preventDefault();
            const target = $(e.currentTarget).attr('href');
            this.showTab(target);
        });

        // Édition des sections
        $(document).on('click', '.edit-section', (e) => {
            e.preventDefault();
            const section = $(e.currentTarget).data('section');
            this.editSection(section);
        });

        // Sauvegarde des sections
        $(document).on('click', '.save-section', (e) => {
            e.preventDefault();
            const section = $(e.currentTarget).data('section');
            this.saveSection(section);
        });

        // Annulation de l'édition
        $(document).on('click', '.cancel-edit', (e) => {
            e.preventDefault();
            this.cancelEdit();
        });

        // Gestion des expériences
        $('#addExperienceBtn').on('click', () => {
            this.showExperienceModal();
        });

        $('#experienceForm').on('submit', (e) => {
            e.preventDefault();
            this.saveExperience();
        });

        $(document).on('click', '.edit-experience', (e) => {
            e.preventDefault();
            const expId = $(e.currentTarget).data('id');
            this.editExperience(expId);
        });

        $(document).on('click', '.delete-experience', (e) => {
            e.preventDefault();
            const expId = $(e.currentTarget).data('id');
            this.deleteExperience(expId);
        });

        // Gestion des compétences
        $('#addSkillBtn').on('click', () => {
            this.showSkillModal();
        });

        $('#skillForm').on('submit', (e) => {
            e.preventDefault();
            this.saveSkill();
        });

        $(document).on('click', '.edit-skill', (e) => {
            e.preventDefault();
            const skillId = $(e.currentTarget).data('id');
            this.editSkill(skillId);
        });

        $(document).on('click', '.delete-skill', (e) => {
            e.preventDefault();
            const skillId = $(e.currentTarget).data('id');
            this.deleteSkill(skillId);
        });

        // Upload d'avatar
        $('#avatarInput').on('change', (e) => {
            this.handleAvatarUpload(e.target.files[0]);
        });

        // Upload de photo de couverture
        $('#coverInput').on('change', (e) => {
            this.handleCoverUpload(e.target.files[0]);
        });

        // Compteurs de caractères
        $('textarea[maxlength]').on('input', (e) => {
            this.updateCharacterCount($(e.target));
        });

        // Validation en temps réel
        $('input[required], textarea[required]').on('blur', (e) => {
            this.validateField($(e.target));
        });

        // Actions de connexion
        $(document).on('click', '.connect-btn', (e) => {
            e.preventDefault();
            const userId = $(e.currentTarget).data('user-id');
            this.sendConnectionRequest(userId);
        });

        // Partage de profil
        $('#shareProfileBtn').on('click', () => {
            this.shareProfile();
        });
    }

    async loadProfile() {
        try {
            const response = await this.makeRequest('../../backend/api/profile/get.php');
            if (response.success) {
                this.user = response.data.user;
                this.experiences = response.data.experiences || [];
                this.skills = response.data.skills || [];
                this.portfolio = response.data.portfolio || [];
                this.updateProfileDisplay();
            }
        } catch (error) {
            console.error('Erreur lors du chargement du profil:', error);
            this.showAlert('danger', 'Erreur lors du chargement du profil');
        }
    }

    updateProfileDisplay() {
        if (!this.user) return;

        // Informations de base
        $('.profile-name').text(`${this.user.first_name} ${this.user.last_name}`);
        $('.profile-title').text(this.user.job_title || 'Titre professionnel');
        $('.profile-location').text(`${this.user.city || ''}, ${this.user.country || 'Cameroun'}`);
        $('.profile-avatar').attr('src', this.user.avatar || '../images/placeholder.svg');
        
        // Statistiques
        $('#profileViews').text(this.user.profile_views || 0);
        $('#connections').text(this.user.connections_count || 0);
        $('#posts').text(this.user.posts_count || 0);

        // Sections du profil
        this.updateAboutSection();
        this.updateContactSection();
        this.updateExperiencesSection();
        this.updateSkillsSection();
        this.updatePortfolioSection();
        this.updateActivitySection();

        // Completion du profil
        this.updateProfileCompletion();
    }

    updateAboutSection() {
        const about = this.user.about || 'Aucune description disponible';
        $('#aboutContent').html(`<p>${about}</p>`);
    }

    updateContactSection() {
        const contact = $('.contact-info');
        contact.empty();

        const contactItems = [
            { icon: 'fa-envelope', label: 'Email', value: this.user.email },
            { icon: 'fa-phone', label: 'Téléphone', value: this.user.phone },
            { icon: 'fa-map-marker-alt', label: 'Adresse', value: this.user.address },
            { icon: 'fa-globe', label: 'Site web', value: this.user.website },
            { icon: 'fa-linkedin', label: 'LinkedIn', value: this.user.linkedin },
            { icon: 'fa-github', label: 'GitHub', value: this.user.github }
        ];

        contactItems.forEach(item => {
            if (item.value) {
                contact.append(`
                    <div class="contact-item">
                        <i class="fas ${item.icon}"></i>
                        <div>
                            <strong>${item.label}:</strong>
                            <span>${item.value}</span>
                        </div>
                    </div>
                `);
            }
        });
    }

    updateExperiencesSection() {
        const container = $('#experiencesContainer');
        container.empty();

        if (this.experiences.length === 0) {
            container.html('<p class="text-muted">Aucune expérience ajoutée</p>');
            return;
        }

        this.experiences.forEach(exp => {
            container.append(this.renderExperience(exp));
        });
    }

    renderExperience(exp) {
        const startDate = new Date(exp.start_date).toLocaleDateString('fr-FR', { 
            year: 'numeric', month: 'long' 
        });
        const endDate = exp.end_date ? 
            new Date(exp.end_date).toLocaleDateString('fr-FR', { year: 'numeric', month: 'long' }) : 
            'Présent';

        return `
            <div class="experience-item" data-id="${exp.id}">
                <div class="experience-icon">
                    <i class="fas fa-briefcase"></i>
                </div>
                <div class="experience-content">
                    <div class="experience-header">
                        <div>
                            <h6 class="experience-title">${exp.job_title}</h6>
                            <div class="experience-company">${exp.company}</div>
                            <div class="experience-period">${startDate} - ${endDate}</div>
                            ${exp.location ? `<div class="experience-location">${exp.location}</div>` : ''}
                        </div>
                        <div class="experience-actions">
                            <button class="btn btn-sm btn-outline-primary edit-experience" data-id="${exp.id}">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger delete-experience" data-id="${exp.id}">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    ${exp.description ? `<div class="experience-description">${exp.description}</div>` : ''}
                </div>
            </div>
        `;
    }

    updateSkillsSection() {
        const container = $('#skillsContainer');
        container.empty();

        if (this.skills.length === 0) {
            container.html('<p class="text-muted">Aucune compétence ajoutée</p>');
            return;
        }

        // Grouper les compétences par catégorie
        const skillsByCategory = this.skills.reduce((acc, skill) => {
            const category = skill.category || 'Autres';
            if (!acc[category]) acc[category] = [];
            acc[category].push(skill);
            return acc;
        }, {});

        Object.keys(skillsByCategory).forEach(category => {
            const categoryHtml = `
                <div class="skill-category">
                    <h6><i class="fas fa-code"></i> ${category}</h6>
                    <div class="skills-list">
                        ${skillsByCategory[category].map(skill => this.renderSkill(skill)).join('')}
                    </div>
                </div>
            `;
            container.append(categoryHtml);
        });
    }

    renderSkill(skill) {
        const levelClass = skill.level.toLowerCase().replace(' ', '');
        return `
            <div class="skill-item" data-id="${skill.id}">
                <div class="skill-info">
                    <div class="skill-name">${skill.name}</div>
                    <div class="skill-experience">${skill.years_experience} ans d'expérience</div>
                </div>
                <div class="skill-level ${levelClass}">${skill.level}</div>
                <div class="skill-actions">
                    <button class="btn btn-sm btn-outline-primary edit-skill" data-id="${skill.id}">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger delete-skill" data-id="${skill.id}">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `;
    }

    updatePortfolioSection() {
        const container = $('#portfolioContainer');
        container.empty();

        if (this.portfolio.length === 0) {
            container.html('<p class="text-muted">Aucun projet dans le portfolio</p>');
            return;
        }

        this.portfolio.forEach(project => {
            container.append(this.renderPortfolioItem(project));
        });
    }

    renderPortfolioItem(project) {
        return `
            <div class="portfolio-item" data-id="${project.id}">
                <div class="portfolio-image">
                    <img src="${project.image || '../images/placeholder.svg'}" alt="${project.title}">
                </div>
                <div class="portfolio-content">
                    <h6 class="portfolio-title">${project.title}</h6>
                    <p class="portfolio-description">${project.description}</p>
                    <div class="portfolio-tags">
                        ${project.tags ? project.tags.split(',').map(tag => 
                            `<span class="portfolio-tag">${tag.trim()}</span>`
                        ).join('') : ''}
                    </div>
                    <div class="portfolio-actions">
                        <small class="text-muted">${new Date(project.created_at).toLocaleDateString('fr-FR')}</small>
                        <div>
                            ${project.demo_url ? `<a href="${project.demo_url}" target="_blank" class="btn btn-sm btn-outline-primary">Démo</a>` : ''}
                            ${project.source_url ? `<a href="${project.source_url}" target="_blank" class="btn btn-sm btn-outline-secondary">Code</a>` : ''}
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    updateActivitySection() {
        // Simuler des activités récentes
        const activities = [
            { type: 'profile', icon: 'fa-user', text: 'Profil mis à jour', time: '2 heures' },
            { type: 'post', icon: 'fa-edit', text: 'Nouvelle publication', time: '1 jour' },
            { type: 'connection', icon: 'fa-user-plus', text: 'Nouvelle connexion', time: '3 jours' }
        ];

        const container = $('#activityContainer');
        container.empty();

        activities.forEach(activity => {
            container.append(`
                <div class="activity-item">
                    <div class="activity-icon bg-primary text-white">
                        <i class="fas ${activity.icon}"></i>
                    </div>
                    <div class="activity-content">
                        <p>${activity.text}</p>
                        <small class="activity-time">Il y a ${activity.time}</small>
                    </div>
                </div>
            `);
        });
    }

    showExperienceModal(experience = null) {
        const modal = $('#experienceModal');
        const form = $('#experienceForm');
        
        if (experience) {
            // Mode édition
            form.find('#expId').val(experience.id);
            form.find('#expJobTitle').val(experience.job_title);
            form.find('#expCompany').val(experience.company);
            form.find('#expLocation').val(experience.location);
            form.find('#expStartDate').val(experience.start_date);
            form.find('#expEndDate').val(experience.end_date);
            form.find('#expDescription').val(experience.description);
            form.find('#expCurrent').prop('checked', !experience.end_date);
            modal.find('.modal-title').text('Modifier l\'expérience');
        } else {
            // Mode ajout
            form[0].reset();
            form.find('#expId').val('');
            modal.find('.modal-title').text('Ajouter une expérience');
        }

        modal.modal('show');
    }

    async saveExperience() {
        const form = $('#experienceForm');
        const formData = new FormData(form[0]);
        
        try {
            const response = await fetch('../../backend/api/profile/experience.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();
            
            if (result.success) {
                $('#experienceModal').modal('hide');
                this.showAlert('success', 'Expérience sauvegardée avec succès');
                this.loadProfile(); // Recharger le profil
            } else {
                this.showAlert('danger', result.message || 'Erreur lors de la sauvegarde');
            }
        } catch (error) {
            this.showAlert('danger', 'Erreur lors de la sauvegarde de l\'expérience');
        }
    }

    editExperience(expId) {
        const experience = this.experiences.find(exp => exp.id == expId);
        if (experience) {
            this.showExperienceModal(experience);
        }
    }

    async deleteExperience(expId) {
        if (!confirm('Êtes-vous sûr de vouloir supprimer cette expérience ?')) {
            return;
        }

        try {
            const response = await this.makeRequest('../../backend/api/profile/experience.php', {
                action: 'delete',
                id: expId
            });

            if (response.success) {
                this.showAlert('success', 'Expérience supprimée avec succès');
                this.loadProfile();
            } else {
                this.showAlert('danger', response.message || 'Erreur lors de la suppression');
            }
        } catch (error) {
            this.showAlert('danger', 'Erreur lors de la suppression de l\'expérience');
        }
    }

    showSkillModal(skill = null) {
        const modal = $('#skillModal');
        const form = $('#skillForm');
        
        if (skill) {
            form.find('#skillId').val(skill.id);
            form.find('#skillName').val(skill.name);
            form.find('#skillCategory').val(skill.category);
            form.find('#skillLevel').val(skill.level);
            form.find('#skillYears').val(skill.years_experience);
            modal.find('.modal-title').text('Modifier la compétence');
        } else {
            form[0].reset();
            form.find('#skillId').val('');
            modal.find('.modal-title').text('Ajouter une compétence');
        }

        modal.modal('show');
    }

    async saveSkill() {
        const form = $('#skillForm');
        const formData = new FormData(form[0]);
        
        try {
            const response = await fetch('../../backend/api/profile/skill.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();
            
            if (result.success) {
                $('#skillModal').modal('hide');
                this.showAlert('success', 'Compétence sauvegardée avec succès');
                this.loadProfile();
            } else {
                this.showAlert('danger', result.message || 'Erreur lors de la sauvegarde');
            }
        } catch (error) {
            this.showAlert('danger', 'Erreur lors de la sauvegarde de la compétence');
        }
    }

    editSkill(skillId) {
        const skill = this.skills.find(s => s.id == skillId);
        if (skill) {
            this.showSkillModal(skill);
        }
    }

    async deleteSkill(skillId) {
        if (!confirm('Êtes-vous sûr de vouloir supprimer cette compétence ?')) {
            return;
        }

        try {
            const response = await this.makeRequest('../../backend/api/profile/skill.php', {
                action: 'delete',
                id: skillId
            });

            if (response.success) {
                this.showAlert('success', 'Compétence supprimée avec succès');
                this.loadProfile();
            } else {
                this.showAlert('danger', response.message || 'Erreur lors de la suppression');
            }
        } catch (error) {
            this.showAlert('danger', 'Erreur lors de la suppression de la compétence');
        }
    }

    async handleAvatarUpload(file) {
        if (!file) return;

        const validation = this.validateImageFile(file);
        if (!validation.valid) {
            this.showAlert('danger', validation.message);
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
                $('.profile-avatar').attr('src', result.data.avatar_url);
                this.showAlert('success', 'Avatar mis à jour avec succès');
            } else {
                this.showAlert('danger', result.message || 'Erreur lors du téléchargement');
            }
        } catch (error) {
            this.showAlert('danger', 'Erreur lors du téléchargement de l\'avatar');
        }
    }

    updateProfileCompletion() {
        const completionItems = [
            { key: 'avatar', completed: !!this.user?.avatar },
            { key: 'about', completed: !!this.user?.about },
            { key: 'contact', completed: !!(this.user?.phone || this.user?.address) },
            { key: 'experience', completed: this.experiences.length > 0 },
            { key: 'skills', completed: this.skills.length > 0 }
        ];

        const completedCount = completionItems.filter(item => item.completed).length;
        const completionPercentage = Math.round((completedCount / completionItems.length) * 100);

        $('#profileCompletion').css('width', `${completionPercentage}%`);
        $('#completionPercentage').text(`${completionPercentage}%`);

        // Mettre à jour la liste des tâches
        const todoList = $('#profileTodos');
        todoList.empty();

        const todos = [
            { key: 'avatar', text: 'Ajouter une photo de profil', completed: !!this.user?.avatar },
            { key: 'about', text: 'Rédiger une description', completed: !!this.user?.about },
            { key: 'contact', text: 'Ajouter des informations de contact', completed: !!(this.user?.phone || this.user?.address) },
            { key: 'experience', text: 'Ajouter une expérience', completed: this.experiences.length > 0 },
            { key: 'skills', text: 'Ajouter des compétences', completed: this.skills.length > 0 }
        ];

        todos.forEach(todo => {
            const icon = todo.completed ? 'fa-check-circle' : 'fa-circle';
            todoList.append(`
                <li><i class="fas ${icon}"></i> ${todo.text}</li>
            `);
        });
    }

    initCharacterCounters() {
        $('textarea[maxlength]').each((index, textarea) => {
            const $textarea = $(textarea);
            const maxLength = parseInt($textarea.attr('maxlength'));
            const counterId = $textarea.attr('id') + 'CharCount';
            
            $textarea.after(`<small id="${counterId}" class="text-muted">0/${maxLength}</small>`);
            this.updateCharacterCount($textarea);
        });
    }

    updateCharacterCount(textarea) {
        const maxLength = parseInt(textarea.attr('maxlength'));
        const currentLength = textarea.val().length;
        const counterId = textarea.attr('id') + 'CharCount';
        
        $(`#${counterId}`).text(`${currentLength}/${maxLength}`);
        
        if (currentLength > maxLength * 0.9) {
            $(`#${counterId}`).removeClass('text-muted').addClass('text-warning');
        } else {
            $(`#${counterId}`).removeClass('text-warning').addClass('text-muted');
        }
    }

    validateImageFile(file) {
        const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        const maxSize = 5 * 1024 * 1024; // 5MB

        if (!validTypes.includes(file.type)) {
            return { valid: false, message: 'Format d\'image non supporté. Utilisez JPG, PNG ou GIF.' };
        }

        if (file.size > maxSize) {
            return { valid: false, message: 'L\'image ne doit pas dépasser 5MB' };
        }

        return { valid: true };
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

    shareProfile() {
        const profileUrl = window.location.href;
        
        if (navigator.share) {
            navigator.share({
                title: `Profil de ${this.user.first_name} ${this.user.last_name}`,
                text: 'Découvrez mon profil professionnel sur Job-Access',
                url: profileUrl
            });
        } else {
            // Fallback: copier l'URL
            navigator.clipboard.writeText(profileUrl).then(() => {
                this.showAlert('success', 'Lien du profil copié dans le presse-papiers');
            });
        }
    }
}

// Initialisation
$(document).ready(() => {
    window.profileManager = new ProfileManager();
});

// Fonctions utilitaires globales
window.ProfileUtils = {
    calculateProfileCompletion: (user, experiences, skills) => {
        const fields = [
            !!user.avatar,
            !!user.about,
            !!user.phone,
            !!user.address,
            experiences.length > 0,
            skills.length > 0
        ];
        
        const completed = fields.filter(Boolean).length;
        return Math.round((completed / fields.length) * 100);
    },

    formatExperienceDuration: (startDate, endDate) => {
        const start = new Date(startDate);
        const end = endDate ? new Date(endDate) : new Date();
        
        const diffTime = Math.abs(end - start);
        const diffMonths = Math.ceil(diffTime / (1000 * 60 * 60 * 24 * 30));
        
        if (diffMonths < 12) {
            return `${diffMonths} mois`;
        } else {
            const years = Math.floor(diffMonths / 12);
            const months = diffMonths % 12;
            return months > 0 ? `${years} ans ${months} mois` : `${years} ans`;
        }
    },

    getSkillLevelColor: (level) => {
        const colors = {
            'debutant': 'danger',
            'intermediaire': 'warning',
            'avance': 'info',
            'expert': 'success'
        };
        return colors[level.toLowerCase()] || 'secondary';
    }
};
