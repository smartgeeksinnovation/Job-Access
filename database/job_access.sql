-- ========================================
-- BASE DE DONNÉES JOB-ACCESS CAMEROUN
-- Smart-Geeks-Innovation 2025
-- ========================================

-- Création de la base de données
CREATE DATABASE IF NOT EXISTS job_access_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE job_access_db;

-- ========================================
-- TABLE DES UTILISATEURS
-- ========================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    user_type ENUM('job_seeker', 'freelancer', 'company', 'enterprise') NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    profile_picture VARCHAR(255) DEFAULT 'default-avatar.png',
    is_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(255),
    is_premium BOOLEAN DEFAULT FALSE,
    premium_expires_at DATETIME NULL,
    location VARCHAR(100),
    bio TEXT,
    website VARCHAR(255),
    linkedin_url VARCHAR(255),
    facebook_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    is_active BOOLEAN DEFAULT TRUE,
    profile_completion_percentage INT DEFAULT 0
);

-- ========================================
-- TABLE DES COMPÉTENCES
-- ========================================
CREATE TABLE skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    category VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ========================================
-- TABLE DES COMPÉTENCES UTILISATEURS
-- ========================================
CREATE TABLE user_skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    skill_id INT NOT NULL,
    level ENUM('debutant', 'intermediaire', 'avance', 'expert') DEFAULT 'debutant',
    years_experience INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_skill (user_id, skill_id)
);

-- ========================================
-- TABLE DES EXPÉRIENCES PROFESSIONNELLES
-- ========================================
CREATE TABLE experiences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    company_name VARCHAR(200) NOT NULL,
    position VARCHAR(200) NOT NULL,
    description TEXT,
    start_date DATE NOT NULL,
    end_date DATE NULL,
    is_current BOOLEAN DEFAULT FALSE,
    location VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ========================================
-- TABLE DES FORMATIONS/DIPLÔMES
-- ========================================
CREATE TABLE educations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    institution VARCHAR(200) NOT NULL,
    degree VARCHAR(200) NOT NULL,
    field_of_study VARCHAR(200),
    start_date DATE NOT NULL,
    end_date DATE NULL,
    is_current BOOLEAN DEFAULT FALSE,
    description TEXT,
    grade VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ========================================
-- TABLE DES PUBLICATIONS/OFFRES
-- ========================================
CREATE TABLE posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    post_type ENUM('job_offer', 'job_search', 'service_offer', 'project', 'announcement') NOT NULL,
    category VARCHAR(100),
    budget_min DECIMAL(10,2) NULL,
    budget_max DECIMAL(10,2) NULL,
    currency VARCHAR(10) DEFAULT 'FCFA',
    location VARCHAR(100),
    is_remote BOOLEAN DEFAULT FALSE,
    deadline DATE NULL,
    is_premium_featured BOOLEAN DEFAULT FALSE,
    status ENUM('active', 'closed', 'paused', 'draft') DEFAULT 'active',
    views_count INT DEFAULT 0,
    applications_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_post_type (post_type),
    INDEX idx_category (category),
    INDEX idx_location (location),
    INDEX idx_created_at (created_at)
);

-- ========================================
-- TABLE DES MÉDIAS (IMAGES/VIDÉOS)
-- ========================================
CREATE TABLE post_media (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type ENUM('image', 'video', 'document') NOT NULL,
    file_size INT NOT NULL,
    mime_type VARCHAR(100),
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
);

-- ========================================
-- TABLE DES CANDIDATURES
-- ========================================
CREATE TABLE applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    applicant_id INT NOT NULL,
    cover_letter TEXT,
    proposed_budget DECIMAL(10,2) NULL,
    status ENUM('pending', 'accepted', 'rejected', 'withdrawn') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (applicant_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_application (post_id, applicant_id)
);

-- ========================================
-- TABLE DES COMMENTAIRES
-- ========================================
CREATE TABLE comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    parent_comment_id INT NULL,
    content TEXT NOT NULL,
    is_edited BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_comment_id) REFERENCES comments(id) ON DELETE CASCADE
);

-- ========================================
-- TABLE DES MESSAGES
-- ========================================
CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    subject VARCHAR(255),
    content TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    is_deleted_by_sender BOOLEAN DEFAULT FALSE,
    is_deleted_by_receiver BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_sender (sender_id),
    INDEX idx_receiver (receiver_id),
    INDEX idx_created_at (created_at)
);

-- ========================================
-- TABLE DES NOTIFICATIONS
-- ========================================
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    related_id INT NULL,
    related_type VARCHAR(50) NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_unread (user_id, is_read),
    INDEX idx_created_at (created_at)
);

-- ========================================
-- TABLE DES ABONNEMENTS PREMIUM
-- ========================================
CREATE TABLE subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    plan_type ENUM('weekly', 'monthly', 'yearly') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'FCFA',
    payment_method ENUM('orange_money', 'mtn_mobile_money', 'visa_card') NOT NULL,
    payment_reference VARCHAR(255),
    status ENUM('pending', 'active', 'expired', 'cancelled') DEFAULT 'pending',
    start_date DATETIME NOT NULL,
    end_date DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_status (user_id, status),
    INDEX idx_end_date (end_date)
);

-- ========================================
-- TABLE DES TRANSACTIONS DE PAIEMENT
-- ========================================
CREATE TABLE payment_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subscription_id INT NOT NULL,
    user_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'FCFA',
    payment_method ENUM('orange_money', 'mtn_mobile_money', 'visa_card') NOT NULL,
    transaction_id VARCHAR(255) UNIQUE,
    external_reference VARCHAR(255),
    status ENUM('pending', 'completed', 'failed', 'cancelled', 'refunded') DEFAULT 'pending',
    payment_data JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_transaction_id (transaction_id),
    INDEX idx_status (status)
);

-- ========================================
-- TABLE DES ÉVALUATIONS/NOTES
-- ========================================
CREATE TABLE ratings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rater_id INT NOT NULL,
    rated_id INT NOT NULL,
    post_id INT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    review TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (rater_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (rated_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE SET NULL,
    UNIQUE KEY unique_rating (rater_id, rated_id, post_id)
);

-- ========================================
-- TABLE DES FAVORIS/SIGNETS
-- ========================================
CREATE TABLE bookmarks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    post_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    UNIQUE KEY unique_bookmark (user_id, post_id)
);

-- ========================================
-- TABLE DES VUES DE PROFIL
-- ========================================
CREATE TABLE profile_views (
    id INT AUTO_INCREMENT PRIMARY KEY,
    viewer_id INT NULL,
    viewed_id INT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (viewer_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (viewed_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_viewed_date (viewed_id, created_at)
);

-- ========================================
-- TABLE DES SIGNALEMENTS
-- ========================================
CREATE TABLE reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reporter_id INT NOT NULL,
    reported_user_id INT NULL,
    reported_post_id INT NULL,
    reported_comment_id INT NULL,
    reason ENUM('spam', 'inappropriate', 'fake', 'harassment', 'other') NOT NULL,
    description TEXT,
    status ENUM('pending', 'reviewed', 'resolved', 'dismissed') DEFAULT 'pending',
    admin_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reported_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reported_post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (reported_comment_id) REFERENCES comments(id) ON DELETE CASCADE
);

-- ========================================
-- TABLE DES SESSIONS UTILISATEUR
-- ========================================
CREATE TABLE user_sessions (
    id VARCHAR(128) PRIMARY KEY,
    user_id INT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_activity (user_id, last_activity)
);

-- ========================================
-- INSERTION DES DONNÉES DE BASE
-- ========================================

-- Compétences populaires au Cameroun
INSERT INTO skills (name, category) VALUES
('Développement Web', 'Informatique'),
('Développement Mobile', 'Informatique'),
('Marketing Digital', 'Marketing'),
('Comptabilité', 'Finance'),
('Gestion de Projet', 'Management'),
('Traduction', 'Langues'),
('Rédaction', 'Communication'),
('Photographie', 'Créatif'),
('Vidéographie', 'Créatif'),
('Enseignement', 'Éducation'),
('Vente', 'Commercial'),
('Service Client', 'Commercial'),
('Menuiserie', 'Artisanat'),
('Électricité', 'Technique'),
('Plomberie', 'Technique'),
('Mécanique Auto', 'Technique'),
('Coiffure', 'Beauté'),
('Couture', 'Mode'),
('Cuisine', 'Restauration'),
('Agriculture', 'Agriculture'),
('Élevage', 'Agriculture'),
('Transport', 'Logistique'),
('Sécurité', 'Sécurité'),
('Nettoyage', 'Services'),
('Jardinage', 'Services');

-- Utilisateur administrateur par défaut
INSERT INTO users (email, password, user_type, first_name, last_name, is_verified, is_active) VALUES
('admin@job-access.cm', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'enterprise', 'Admin', 'Job-Access', TRUE, TRUE);

-- ========================================
-- VUES POUR OPTIMISER LES REQUÊTES
-- ========================================

-- Vue pour les statistiques utilisateur
CREATE VIEW user_stats AS
SELECT 
    u.id,
    u.email,
    u.first_name,
    u.last_name,
    u.user_type,
    u.is_premium,
    u.created_at,
    COUNT(DISTINCT p.id) as posts_count,
    COUNT(DISTINCT a.id) as applications_count,
    COUNT(DISTINCT r.id) as ratings_count,
    AVG(r.rating) as average_rating,
    COUNT(DISTINCT pv.id) as profile_views_count
FROM users u
LEFT JOIN posts p ON u.id = p.user_id
LEFT JOIN applications a ON u.id = a.applicant_id
LEFT JOIN ratings r ON u.id = r.rated_id
LEFT JOIN profile_views pv ON u.id = pv.viewed_id
GROUP BY u.id;

-- Vue pour les posts avec statistiques
CREATE VIEW posts_with_stats AS
SELECT 
    p.*,
    u.first_name,
    u.last_name,
    u.profile_picture,
    u.is_premium,
    COUNT(DISTINCT c.id) as comments_count,
    COUNT(DISTINCT a.id) as applications_count,
    COUNT(DISTINCT b.id) as bookmarks_count
FROM posts p
JOIN users u ON p.user_id = u.id
LEFT JOIN comments c ON p.id = c.post_id
LEFT JOIN applications a ON p.id = a.post_id
LEFT JOIN bookmarks b ON p.id = b.post_id
GROUP BY p.id;

-- ========================================
-- INDEX POUR OPTIMISER LES PERFORMANCES
-- ========================================

-- Index pour la recherche de posts
CREATE INDEX idx_posts_search ON posts(title, description);
CREATE INDEX idx_posts_type_status ON posts(post_type, status);
CREATE INDEX idx_posts_location_remote ON posts(location, is_remote);

-- Index pour les messages
CREATE INDEX idx_messages_conversation ON messages(sender_id, receiver_id, created_at);

-- Index pour les notifications non lues
CREATE INDEX idx_notifications_unread ON notifications(user_id, is_read, created_at);

-- ========================================
-- TRIGGERS POUR AUTOMATISER CERTAINES ACTIONS
-- ========================================

-- Trigger pour mettre à jour le pourcentage de completion du profil
DELIMITER //
CREATE TRIGGER update_profile_completion 
AFTER UPDATE ON users 
FOR EACH ROW 
BEGIN
    DECLARE completion INT DEFAULT 0;
    
    -- Calcul du pourcentage basé sur les champs remplis
    IF NEW.first_name IS NOT NULL AND NEW.first_name != '' THEN SET completion = completion + 10; END IF;
    IF NEW.last_name IS NOT NULL AND NEW.last_name != '' THEN SET completion = completion + 10; END IF;
    IF NEW.phone IS NOT NULL AND NEW.phone != '' THEN SET completion = completion + 10; END IF;
    IF NEW.location IS NOT NULL AND NEW.location != '' THEN SET completion = completion + 10; END IF;
    IF NEW.bio IS NOT NULL AND NEW.bio != '' THEN SET completion = completion + 20; END IF;
    IF NEW.profile_picture != 'default-avatar.png' THEN SET completion = completion + 10; END IF;
    
    -- Vérifier s'il y a des compétences
    IF (SELECT COUNT(*) FROM user_skills WHERE user_id = NEW.id) > 0 THEN SET completion = completion + 15; END IF;
    
    -- Vérifier s'il y a des expériences
    IF (SELECT COUNT(*) FROM experiences WHERE user_id = NEW.id) > 0 THEN SET completion = completion + 15; END IF;
    
    UPDATE users SET profile_completion_percentage = completion WHERE id = NEW.id;
END//
DELIMITER ;

-- Trigger pour créer une notification lors d'une nouvelle candidature
DELIMITER //
CREATE TRIGGER notify_new_application 
AFTER INSERT ON applications 
FOR EACH ROW 
BEGIN
    INSERT INTO notifications (user_id, type, title, message, related_id, related_type)
    SELECT 
        p.user_id,
        'new_application',
        'Nouvelle candidature',
        CONCAT(u.first_name, ' ', u.last_name, ' a postulé à votre offre'),
        NEW.id,
        'application'
    FROM posts p
    JOIN users u ON NEW.applicant_id = u.id
    WHERE p.id = NEW.post_id;
END//
DELIMITER ;

-- Trigger pour incrémenter le compteur de vues
DELIMITER //
CREATE TRIGGER increment_post_views 
AFTER INSERT ON profile_views 
FOR EACH ROW 
BEGIN
    UPDATE posts SET views_count = views_count + 1 
    WHERE user_id = NEW.viewed_id;
END//
DELIMITER ;

-- ========================================
-- PROCÉDURES STOCKÉES UTILES
-- ========================================

-- Procédure pour nettoyer les sessions expirées
DELIMITER //
CREATE PROCEDURE CleanExpiredSessions()
BEGIN
    DELETE FROM user_sessions 
    WHERE last_activity < DATE_SUB(NOW(), INTERVAL 30 DAY);
END//
DELIMITER ;

-- Procédure pour mettre à jour les abonnements expirés
DELIMITER //
CREATE PROCEDURE UpdateExpiredSubscriptions()
BEGIN
    UPDATE users u
    JOIN subscriptions s ON u.id = s.user_id
    SET u.is_premium = FALSE, u.premium_expires_at = NULL
    WHERE s.end_date < NOW() AND s.status = 'active';
    
    UPDATE subscriptions 
    SET status = 'expired'
    WHERE end_date < NOW() AND status = 'active';
END//
DELIMITER ;

-- ========================================
-- ÉVÉNEMENTS PROGRAMMÉS
-- ========================================

-- Nettoyage automatique des sessions expirées (quotidien)
CREATE EVENT IF NOT EXISTS cleanup_sessions
ON SCHEDULE EVERY 1 DAY
STARTS CURRENT_TIMESTAMP
DO CALL CleanExpiredSessions();

-- Mise à jour des abonnements expirés (toutes les heures)
CREATE EVENT IF NOT EXISTS update_expired_subs
ON SCHEDULE EVERY 1 HOUR
STARTS CURRENT_TIMESTAMP
DO CALL UpdateExpiredSubscriptions();

-- ========================================
-- COMMENTAIRES ET DOCUMENTATION
-- ========================================

/*
STRUCTURE DE LA BASE DE DONNÉES JOB-ACCESS

1. TABLES PRINCIPALES:
   - users: Gestion des utilisateurs (chercheurs, freelances, entreprises)
   - posts: Publications (offres d'emploi, services, projets)
   - messages: Système de messagerie interne
   - subscriptions: Gestion des abonnements premium

2. TABLES DE LIAISON:
   - user_skills: Compétences des utilisateurs
   - applications: Candidatures aux offres
   - comments: Commentaires sur les publications
   - ratings: Système d'évaluation

3. TABLES DE SUPPORT:
   - notifications: Notifications système
   - bookmarks: Favoris des utilisateurs
   - reports: Signalements
   - payment_transactions: Historique des paiements

4. SÉCURITÉ:
   - Mots de passe hashés avec password_hash()
   - Sessions sécurisées
   - Tokens de vérification email
   - Protection contre les injections SQL

5. OPTIMISATIONS:
   - Index sur les colonnes fréquemment utilisées
   - Vues pour les requêtes complexes
   - Triggers pour l'automatisation
   - Événements programmés pour la maintenance

6. ADAPTATION CAMEROUNAISE:
   - Support des devises locales (FCFA)
   - Intégration Orange Money et MTN Mobile Money
   - Champs adaptés au contexte local
   - Gestion des connexions intermittentes
*/
