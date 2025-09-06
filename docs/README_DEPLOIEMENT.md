# 🚀 Job-Access - Guide de Déploiement Complet

## 📋 Résumé Exécutif

L'application **Job-Access** est maintenant prête pour le déploiement en production. Ce guide vous accompagne dans la configuration des APIs de paiement et le déploiement sécurisé avec HTTPS.

---

## 🔑 Configuration des APIs de Paiement

### Orange Money API

**Étapes d'inscription :**
1. **Inscription partenaire** : https://developer.orange.com/
2. **Documents requis** :
   - Registre de commerce
   - Statuts de l'entreprise  
   - Pièce d'identité du représentant
   - Description détaillée du projet

**Configuration production :**
```php
// Dans api/config/constants.php
define('ORANGE_MONEY_API_URL', 'https://api.orange.com/orange-money-webpay/cm/v1');
define('ORANGE_MONEY_MERCHANT_KEY', 'VOTRE_CLE_PRODUCTION');
```

### MTN Mobile Money API

**Étapes d'inscription :**
1. **Inscription développeur** : https://momodeveloper.mtn.com/
2. **Documents requis** :
   - Licence d'exploitation
   - Certificat d'incorporation
   - Lettre de motivation

**Configuration production :**
```php
// Dans api/config/constants.php
define('MTN_MOMO_API_URL', 'https://proxy.momoapi.mtn.com');
define('MTN_MOMO_SUBSCRIPTION_KEY', 'VOTRE_SUBSCRIPTION_KEY');
```

### Sécurisation des Clés

**Fichier .env (recommandé) :**
```env
ORANGE_MONEY_MERCHANT_KEY=votre_cle_orange
MTN_MOMO_SUBSCRIPTION_KEY=votre_cle_mtn
MTN_MOMO_USER_ID=votre_user_id
MTN_MOMO_API_KEY=votre_api_key
```

---

## 🌐 Déploiement Serveur HTTPS

### Options d'Hébergement

**Hébergeurs Camerounais :**
- Camtel Cloud : https://cloud.camtel.cm/
- Afriland Hosting : https://hosting.afrilandbank.com/
- Nexah : https://nexah.net/

**Spécifications VPS recommandées :**
- **CPU** : 2 vCPU
- **RAM** : 4 GB
- **Stockage** : 50 GB SSD
- **OS** : Ubuntu 22.04 LTS

### Installation LAMP Stack

```bash
# Mise à jour système
apt update && apt upgrade -y

# Installation Apache, MySQL, PHP
apt install apache2 mysql-server php8.1 php8.1-mysql php8.1-curl php8.1-gd php8.1-mbstring php8.1-xml php8.1-zip -y

# Démarrage services
systemctl start apache2 mysql
systemctl enable apache2 mysql
```

### Configuration SSL avec Let's Encrypt

```bash
# Installation Certbot
snap install --classic certbot
ln -s /snap/bin/certbot /usr/bin/certbot

# Obtention certificat SSL
certbot certonly --standalone -d job-access.cm -d www.job-access.cm

# Configuration auto-renouvellement
echo "0 12 * * * /usr/bin/certbot renew --quiet" | crontab -
```

### Configuration Apache HTTPS

**VirtualHost SSL (/etc/apache2/sites-available/job-access.conf) :**
```apache
<VirtualHost *:443>
    ServerName job-access.cm
    DocumentRoot /var/www/job-access
    
    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/job-access.cm/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/job-access.cm/privkey.pem
    
    # Headers de sécurité
    Header always set Strict-Transport-Security "max-age=63072000; includeSubDomains"
    Header always set X-Content-Type-Options nosniff
    Header always set X-Frame-Options DENY
    Header always set X-XSS-Protection "1; mode=block"
</VirtualHost>

# Redirection HTTP vers HTTPS
<VirtualHost *:80>
    ServerName job-access.cm
    Redirect permanent / https://job-access.cm/
</VirtualHost>
```

---

## 🔐 Sécurisation Production

### Configuration Base de Données

```bash
# Sécurisation MySQL
mysql_secure_installation

# Création base et utilisateur
mysql -u root -p
CREATE DATABASE job_access CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'jobaccess'@'localhost' IDENTIFIED BY 'MotDePasseSecurise123!';
GRANT ALL PRIVILEGES ON job_access.* TO 'jobaccess'@'localhost';
```

### Fichier .htaccess

```apache
# Protection fichiers sensibles
<Files ".env">
    Order allow,deny
    Deny from all
</Files>

# Redirection HTTPS forcée
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# Protection contre injections
RewriteCond %{QUERY_STRING} (<|%3C).*script.*(>|%3E) [NC]
RewriteRule ^(.*)$ - [F,L]
```

### Firewall et Protection

```bash
# Configuration UFW
ufw allow ssh
ufw allow 'Apache Full'
ufw enable

# Protection brute force
apt install fail2ban -y
systemctl enable fail2ban
```

---

## 📊 Monitoring et Maintenance

### Sauvegarde Automatique

**Script de sauvegarde (/usr/local/bin/backup-job-access.sh) :**
```bash
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/backups/job-access"
mkdir -p $BACKUP_DIR

# Sauvegarde base de données
mysqldump -u jobaccess -p'MotDePasseSecurise123!' job_access > $BACKUP_DIR/db_$DATE.sql

# Sauvegarde fichiers
tar -czf $BACKUP_DIR/files_$DATE.tar.gz /var/www/job-access

# Nettoyage (garder 7 jours)
find $BACKUP_DIR -name "*.sql" -mtime +7 -delete
find $BACKUP_DIR -name "*.tar.gz" -mtime +7 -delete
```

**Crontab pour sauvegarde quotidienne :**
```bash
0 2 * * * /usr/local/bin/backup-job-access.sh
```

### Configuration DNS

**Enregistrements DNS requis :**
```
Type    Nom                 Valeur
A       job-access.cm       IP_DU_SERVEUR
A       www.job-access.cm   IP_DU_SERVEUR
CNAME   api.job-access.cm   job-access.cm
```

---

## ✅ Checklist de Déploiement

### Pré-déploiement
- [ ] Inscription aux APIs Orange Money et MTN MoMo
- [ ] Obtention des clés API de production
- [ ] Achat nom de domaine (job-access.cm)
- [ ] Choix hébergeur et configuration VPS

### Installation
- [ ] Installation LAMP stack sur serveur
- [ ] Configuration base de données MySQL
- [ ] Upload fichiers application
- [ ] Configuration permissions (755/644)
- [ ] Installation certificat SSL Let's Encrypt

### Configuration
- [ ] Configuration VirtualHost Apache avec SSL
- [ ] Création fichier .env avec clés API
- [ ] Configuration .htaccess sécurisé
- [ ] Test fonctionnement HTTPS
- [ ] Configuration DNS

### Sécurité
- [ ] Activation firewall UFW
- [ ] Installation Fail2Ban
- [ ] Configuration headers sécurité
- [ ] Test vulnérabilités (OWASP)
- [ ] Sauvegarde automatique configurée

### Tests Production
- [ ] Test inscription/connexion utilisateurs
- [ ] Test upload fichiers et avatars
- [ ] Test paiements Orange Money
- [ ] Test paiements MTN Mobile Money
- [ ] Test messagerie et notifications
- [ ] Test responsive design mobile

---

## 🆘 Support et Dépannage

### Contacts API
- **Orange Money** : api-support@orange.cm
- **MTN MoMo** : api.support@mtn.cm

### Logs Importants
```bash
# Logs Apache
tail -f /var/log/apache2/job-access_error.log

# Logs application
tail -f /var/www/job-access/logs/app.log

# Logs MySQL
tail -f /var/log/mysql/error.log
```

### Tests de Fonctionnement
```bash
# Test SSL
openssl s_client -connect job-access.cm:443

# Test DNS
nslookup job-access.cm

# Test base de données
mysql -u jobaccess -p job_access
```

---

## 📈 Prochaines Étapes

Après le déploiement réussi :

1. **Marketing et Communication**
   - Campagne de lancement sur réseaux sociaux
   - Partenariats avec entreprises camerounaises
   - Référencement SEO

2. **Améliorations Futures**
   - Application mobile (React Native/Flutter)
   - Système de recommandations IA
   - Intégration vidéoconférences

3. **Expansion**
   - Extension vers autres pays d'Afrique centrale
   - Nouvelles méthodes de paiement
   - Fonctionnalités entreprises avancées

---

**L'application Job-Access est maintenant prête pour révolutionner le marché de l'emploi au Cameroun ! 🇨🇲**
