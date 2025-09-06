/*
===============================================
JOB-ACCESS - AUTHENTIFICATION JAVASCRIPT
Smart-Geeks-Innovation 2025
Scripts pour les pages d'authentification
===============================================
*/

class AuthManager {
    constructor() {
        this.currentStep = 1;
        this.maxSteps = 3;
        this.formData = {};
        this.init();
    }

    init() {
        this.bindEvents();
        this.initPasswordStrength();
        this.initFormValidation();
    }

    bindEvents() {
        // Navigation entre les étapes
        $(document).on('click', '#nextStep1, #nextStep2', (e) => {
            e.preventDefault();
            this.nextStep();
        });

        $(document).on('click', '#prevStep2, #prevStep3', (e) => {
            e.preventDefault();
            this.prevStep();
        });

        // Sélection du type de compte
        $(document).on('click', '.account-type-card', (e) => {
            $('.account-type-card').removeClass('selected');
            $(e.currentTarget).addClass('selected');
            const accountType = $(e.currentTarget).data('type');
            $('#nextStep2').prop('disabled', false);
            this.formData.accountType = accountType;
        });

        // Toggle password visibility
        $(document).on('click', '#togglePassword, .password-toggle', (e) => {
            e.preventDefault();
            const button = $(e.currentTarget);
            const input = button.closest('.password-field').find('input[type="password"], input[type="text"]');
            const icon = button.find('i');
            
            if (input.attr('type') === 'password') {
                input.attr('type', 'text');
                icon.removeClass('fa-eye').addClass('fa-eye-slash');
            } else {
                input.attr('type', 'password');
                icon.removeClass('fa-eye-slash').addClass('fa-eye');
            }
        });

        // Soumission des formulaires
        $('#loginForm').on('submit', (e) => {
            e.preventDefault();
            this.handleLogin();
        });

        // Soumission du formulaire d'inscription
        $('#registerForm').on('submit', (e) => {
            e.preventDefault();
            this.handleRegister();
        });

        // Bouton créer le compte
        $(document).on('click', '#submitRegister', (e) => {
            e.preventDefault();
            this.handleRegister();
        });

        // Validation en temps réel
        $('input[required]').on('blur', (e) => {
            this.validateField($(e.target));
        });

        // Vérification de la force du mot de passe
        $('#password, #registerPassword').on('input', (e) => {
            this.checkPasswordStrength($(e.target));
        });

        // Confirmation du mot de passe
        $('#confirmPassword').on('input', (e) => {
            this.checkPasswordMatch();
        });
    }

    nextStep() {
        if (this.validateCurrentStep()) {
            if (this.currentStep < this.maxSteps) {
                // Masquer l'étape actuelle
                $(`.step-content[data-step="${this.currentStep}"]`).addClass('d-none');
                
                this.currentStep++;
                
                // Afficher la nouvelle étape
                $(`.step-content[data-step="${this.currentStep}"]`).removeClass('d-none');
                
                this.updateProgressSteps();
            }
        }
    }

    prevStep() {
        if (this.currentStep > 1) {
            // Masquer l'étape actuelle
            $(`.step-content[data-step="${this.currentStep}"]`).addClass('d-none');
            
            this.currentStep--;
            
            // Afficher l'étape précédente
            $(`.step-content[data-step="${this.currentStep}"]`).removeClass('d-none');
            
            this.updateProgressSteps();
        }
    }

    updateProgressSteps() {
        $('.step').removeClass('active');
        $(`.step[data-step="${this.currentStep}"]`).addClass('active');
        $('.btn-next').toggle(this.currentStep < this.maxSteps);
        $('.btn-submit').toggle(this.currentStep === this.maxSteps);
    }

    validateCurrentStep() {
        const currentStepContent = $(`.step-content[data-step="${this.currentStep}"]`);
        const requiredFields = currentStepContent.find('input[required], select[required]');
        let isValid = true;

        requiredFields.each((index, field) => {
            if (!this.validateField($(field))) {
                isValid = false;
            }
        });

        // Validation spéciale pour les mots de passe si on est sur l'étape 2
        if (this.currentStep === 2) {
            const password = $('#password').val();
            const confirmPassword = $('#confirmPassword').val();
            
            if (password && confirmPassword && password !== confirmPassword) {
                isValid = false;
                // Déclencher la validation visuelle
                $('#confirmPassword').addClass('is-invalid').removeClass('is-valid');
            } else if (password && confirmPassword && password === confirmPassword) {
                $('#confirmPassword').addClass('is-valid').removeClass('is-invalid');
            }
        }

        return isValid;
    }

    validateField(field) {
        const value = field.val().trim();
        const fieldName = field.attr('name');
        let isValid = true;
        let errorMessage = '';

        // Validation de base (champ requis)
        if (field.prop('required') && !value) {
            isValid = false;
            errorMessage = 'Ce champ est requis';
        }

        // Validations spécifiques
        switch (fieldName) {
            case 'email':
                if (value && !this.isValidEmail(value)) {
                    isValid = false;
                    errorMessage = 'Adresse email invalide';
                }
                break;
            case 'phone':
                if (value && !this.isValidPhone(value)) {
                    isValid = false;
                    errorMessage = 'Numéro de téléphone invalide';
                }
                break;
            case 'password':
            case 'registerPassword':
                if (value && value.length < 8) {
                    isValid = false;
                    errorMessage = 'Le mot de passe doit contenir au moins 8 caractères';
                }
                break;
            case 'confirmPassword':
                const password = $('#password').val() || $('#registerPassword').val();
                if (value && value !== password) {
                    isValid = false;
                    errorMessage = 'Les mots de passe ne correspondent pas';
                }
                break;
        }

        // Afficher le résultat de la validation
        this.showFieldValidation(field, isValid, errorMessage);
        return isValid;
    }

    showFieldValidation(field, isValid, errorMessage) {
        field.removeClass('is-valid is-invalid');
        field.siblings('.invalid-feedback, .valid-feedback').remove();

        if (isValid) {
            field.addClass('is-valid');
            field.after('<div class="valid-feedback">Valide</div>');
        } else {
            field.addClass('is-invalid');
            field.after(`<div class="invalid-feedback">${errorMessage}</div>`);
        }
    }

    saveStepData() {
        const currentStepContent = $(`.step-content[data-step="${this.currentStep - 1}"]`);
        const inputs = currentStepContent.find('input, select');
        
        inputs.each((index, input) => {
            const field = $(input);
            this.formData[field.attr('name')] = field.val();
        });
    }

    initPasswordStrength() {
        // Créer l'indicateur de force si nécessaire
        if ($('#password, #registerPassword').length && !$('.password-strength').length) {
            $('#password, #registerPassword').after(`
                <div class="password-strength mt-2">
                    <div class="progress">
                        <div class="progress-bar" role="progressbar"></div>
                    </div>
                    <small class="text-muted">Force du mot de passe</small>
                </div>
            `);
        }
    }

    checkPasswordStrength(passwordField) {
        const password = passwordField.val();
        const strengthContainer = passwordField.siblings('.password-strength');
        const progressBar = strengthContainer.find('.progress-bar');
        
        let strength = 0;
        let strengthText = '';
        let strengthClass = '';

        if (password.length >= 8) strength++;
        if (/[a-z]/.test(password)) strength++;
        if (/[A-Z]/.test(password)) strength++;
        if (/[0-9]/.test(password)) strength++;
        if (/[^A-Za-z0-9]/.test(password)) strength++;

        switch (strength) {
            case 0:
            case 1:
                strengthText = 'Très faible';
                strengthClass = 'weak';
                break;
            case 2:
                strengthText = 'Faible';
                strengthClass = 'fair';
                break;
            case 3:
                strengthText = 'Moyen';
                strengthClass = 'good';
                break;
            case 4:
            case 5:
                strengthText = 'Fort';
                strengthClass = 'strong';
                break;
        }

        strengthContainer.removeClass('weak fair good strong').addClass(strengthClass);
        strengthContainer.find('small').text(`Force du mot de passe: ${strengthText}`);
    }

    checkPasswordMatch() {
        const password = $('#registerPassword').val();
        const confirmPassword = $('#confirmPassword').val();
        
        if (confirmPassword) {
            this.validateField($('#confirmPassword'));
        }
    }

    initFormValidation() {
        // Désactiver la validation HTML5 par défaut
        $('form').attr('novalidate', true);
    }

    async handleLogin() {
        const formData = {
            email: $('#email').val(),
            password: $('#password').val(),
            remember: $('#rememberMe').is(':checked')
        };

        try {
            this.showLoading(true);
            const response = await this.makeRequest('../../backend/api/auth/login.php', formData);
            
            if (response.success) {
                this.showAlert('success', 'Connexion réussie! Redirection...');
                setTimeout(() => {
                    window.location.href = 'dashboard.html';
                }, 1500);
            } else {
                this.showAlert('danger', response.message || 'Erreur de connexion');
            }
        } catch (error) {
            this.showAlert('danger', 'Erreur de connexion. Veuillez réessayer.');
        } finally {
            this.showLoading(false);
        }
    }

    async handleRegister() {
        // Collecter toutes les données du formulaire
        const allData = { ...this.formData };
        $('.step-content input, .step-content select').each((index, input) => {
            const field = $(input);
            allData[field.attr('name')] = field.val();
        });

        try {
            this.showLoading(true);
            const response = await this.makeRequest('../../backend/api/auth/register.php', allData);
            
            if (response.success) {
                this.showAlert('success', 'Inscription réussie! Vérifiez votre email.');
                setTimeout(() => {
                    window.location.href = 'login.html';
                }, 2000);
            } else {
                this.showAlert('danger', response.message || 'Erreur d\'inscription');
            }
        } catch (error) {
            this.showAlert('danger', 'Erreur d\'inscription. Veuillez réessayer.');
        } finally {
            this.showLoading(false);
        }
    }

    async makeRequest(url, data) {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(data)
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        return await response.json();
    }

    showLoading(show) {
        if (show) {
            $('body').append(`
                <div class="loading-overlay">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Chargement...</span>
                    </div>
                </div>
            `);
        } else {
            $('.loading-overlay').remove();
        }
    }

    showAlert(type, message) {
        const alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        $('.alert').remove();
        $('form').prepend(alertHtml);
        
        // Auto-dismiss après 5 secondes
        setTimeout(() => {
            $('.alert').alert('close');
        }, 5000);
    }

    isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    isValidPhone(phone) {
        // Format camerounais: +237XXXXXXXXX ou 6XXXXXXXX
        const phoneRegex = /^(\+237|237)?[6-9]\d{8}$/;
        return phoneRegex.test(phone.replace(/\s/g, ''));
    }
}

// Initialisation
$(document).ready(() => {
    window.authManager = new AuthManager();
});

// Fonctions utilitaires globales
window.AuthUtils = {
    // Formater le numéro de téléphone
    formatPhone: (phone) => {
        const cleaned = phone.replace(/\D/g, '');
        if (cleaned.startsWith('237')) {
            return '+' + cleaned;
        } else if (cleaned.length === 9) {
            return '+237' + cleaned;
        }
        return phone;
    },

    // Vérifier la force du mot de passe
    getPasswordStrength: (password) => {
        let score = 0;
        if (password.length >= 8) score++;
        if (/[a-z]/.test(password)) score++;
        if (/[A-Z]/.test(password)) score++;
        if (/[0-9]/.test(password)) score++;
        if (/[^A-Za-z0-9]/.test(password)) score++;
        return score;
    },

    // Générer un mot de passe sécurisé
    generatePassword: (length = 12) => {
        const charset = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
        let password = '';
        for (let i = 0; i < length; i++) {
            password += charset.charAt(Math.floor(Math.random() * charset.length));
        }
        return password;
    }
};
