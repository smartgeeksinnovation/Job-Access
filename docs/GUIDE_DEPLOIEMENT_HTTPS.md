# Guide de Déploiement Serveur HTTPS

## 🚀 Options de Déploiement

### 1. Hébergement Partagé (Recommandé pour débuter)

**Hébergeurs Camerounais :**
- **Camtel Cloud** : https://cloud.camtel.cm/
- **Afriland Hosting** : https://hosting.afrilandbank.com/
- **Nexah** : https://nexah.net/

**Hébergeurs Internationaux :**
- **Hostinger** : Support PHP/MySQL, SSL gratuit
- **OVH** : Serveurs en France, latence optimale
- **DigitalOcean** : VPS flexibles

### 2. Serveur VPS (Production recommandée)

**Spécifications minimales :**
- **CPU** : 2 vCPU
- **RAM** : 4 GB
- **Stockage** : 50 GB SSD
- **Bande passante** : Illimitée
- **OS** : Ubuntu 22.04 LTS

---

## 🔧 Configuration Serveur Ubuntu

### 1. Mise à jour du Système

```bash
# Connexion SSH au serveur
ssh root@votre-serveur-ip

# Mise à jour
apt update && apt upgrade -y

# Créer un utilisateur non-root
adduser jobaccess
usermod -aG sudo jobaccess
```

### 2. Installation LAMP Stack

```bash
# Installation Apache, MySQL, PHP
apt install apache2 mysql-server php8.1 php8.1-mysql php8.1-curl php8.1-gd php8.1-mbstring php8.1-xml php8.1-zip -y

# Démarrage des services
systemctl start apache2
systemctl start mysql
systemctl enable apache2
systemctl enable mysql
```

### 3. Configuration MySQL

```bash
# Sécurisation MySQL
mysql_secure_installation

# Connexion MySQL
mysql -u root -p

# Création base de données
CREATE DATABASE job_access CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'jobaccess'@'localhost' IDENTIFIED BY 'MotDePasseSecurise123!';
GRANT ALL PRIVILEGES ON job_access.* TO 'jobaccess'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 4. Configuration Apache

```bash
# Créer le VirtualHost
nano /etc/apache2/sites-available/job-access.conf
```

Contenu du fichier :
```apache
<VirtualHost *:80>
    ServerName job-access.cm
    ServerAlias www.job-access.cm
    DocumentRoot /var/www/job-access
    
    <Directory /var/www/job-access>
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/job-access_error.log
    CustomLog ${APACHE_LOG_DIR}/job-access_access.log combined
</VirtualHost>
```

```bash
# Activer le site et modules
a2ensite job-access.conf
a2enmod rewrite
a2enmod ssl
systemctl reload apache2
```

---

## 🔒 Configuration HTTPS avec Let's Encrypt

### 1. Installation Certbot

```bash
# Installation Certbot
apt install snapd -y
snap install core; snap refresh core
snap install --classic certbot

# Lien symbolique
ln -s /snap/bin/certbot /usr/bin/certbot
```

### 2. Obtention Certificat SSL

```bash
# Arrêter Apache temporairement
systemctl stop apache2

# Obtenir le certificat
certbot certonly --standalone -d job-access.cm -d www.job-access.cm

# Redémarrer Apache
systemctl start apache2
```

### 3. Configuration HTTPS

```bash
# Modifier le VirtualHost
nano /etc/apache2/sites-available/job-access.conf
```

Ajouter la configuration HTTPS :
```apache
<VirtualHost *:443>
    ServerName job-access.cm
    ServerAlias www.job-access.cm
    DocumentRoot /var/www/job-access
    
    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/job-access.cm/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/job-access.cm/privkey.pem
    
    <Directory /var/www/job-access>
        AllowOverride All
        Require all granted
    </Directory>
    
    # Headers de sécurité
    Header always set Strict-Transport-Security "max-age=63072000; includeSubDomains; preload"
    Header always set X-Content-Type-Options nosniff
    Header always set X-Frame-Options DENY
    Header always set X-XSS-Protection "1; mode=block"
    Header always set Referrer-Policy "strict-origin-when-cross-origin"
    
    ErrorLog ${APACHE_LOG_DIR}/job-access_ssl_error.log
    CustomLog ${APACHE_LOG_DIR}/job-access_ssl_access.log combined
</VirtualHost>

# Redirection HTTP vers HTTPS
<VirtualHost *:80>
    ServerName job-access.cm
    ServerAlias www.job-access.cm
    Redirect permanent / https://job-access.cm/
</VirtualHost>
```

### 4. Renouvellement Automatique

```bash
# Test du renouvellement
certbot renew --dry-run

# Crontab pour renouvellement automatique
crontab -e

# Ajouter cette ligne
0 12 * * * /usr/bin/certbot renew --quiet
```

---

## 📁 Déploiement de l'Application

### 1. Upload des Fichiers

```bash
# Créer le répertoire
mkdir -p /var/www/job-access
chown -R www-data:www-data /var/www/job-access

# Upload via SCP/SFTP
scp -r /chemin/local/Job-Access/* user@serveur:/var/www/job-access/

# Ou via Git
cd /var/www/job-access
git clone https://github.com/votre-repo/Job-Access.git .
```

### 2. Configuration Permissions

```bash
# Permissions fichiers
find /var/www/job-access -type f -exec chmod 644 {} \;
find /var/www/job-access -type d -exec chmod 755 {} \;

# Dossiers uploads
mkdir -p /var/www/job-access/uploads/{avatars,documents,posts}
chown -R www-data:www-data /var/www/job-access/uploads
chmod -R 755 /var/www/job-access/uploads
```

### 3. Configuration Base de Données

```bash
# Import de la base
mysql -u jobaccess -p job_access < /var/www/job-access/database/job_access.sql
```

### 4. Configuration PHP

```bash
# Modifier la configuration PHP
nano /etc/php/8.1/apache2/php.ini
```

Paramètres importants :
```ini
upload_max_filesize = 10M
post_max_size = 12M
max_execution_time = 300
memory_limit = 256M
session.cookie_secure = 1
session.cookie_httponly = 1
session.cookie_samesite = "Strict"
```

---

## 🔐 Sécurisation Production

### 1. Fichier .htaccess

Créer `/var/www/job-access/.htaccess` :
```apache
# Protection des fichiers sensibles
<Files ".env">
    Order allow,deny
    Deny from all
</Files>

<Files "*.sql">
    Order allow,deny
    Deny from all
</Files>

# Redirection HTTPS
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# Protection contre les injections
RewriteCond %{QUERY_STRING} (<|%3C).*script.*(>|%3E) [NC,OR]
RewriteCond %{QUERY_STRING} GLOBALS(=|\[|\%[0-9A-Z]{0,2}) [OR]
RewriteCond %{QUERY_STRING} _REQUEST(=|\[|\%[0-9A-Z]{0,2}) [OR]
RewriteCond %{QUERY_STRING} ^.*(\[|\]|\(|\)|<|>|ê|"|;|\?|\*|=$).* [NC,OR]
RewriteCond %{QUERY_STRING} ^.*("|'|<|>|\|{|\}).* [NC,OR]
RewriteCond %{QUERY_STRING} ^.*(%0|%A|%B|%C|%D|%E|%F|127\.0).* [NC,OR]
RewriteCond %{QUERY_STRING} ^.*(globals|encode|localhost|loopback).* [NC,OR]
RewriteCond %{QUERY_STRING} ^.*(request|select|insert|union|declare).* [NC]
RewriteRule ^(.*)$ - [F,L]
```

### 2. Configuration Variables d'Environnement

```bash
# Créer le fichier .env
nano /var/www/job-access/.env
```

```env
# Base de données
DB_HOST=localhost
DB_NAME=job_access
DB_USER=jobaccess
DB_PASS=MotDePasseSecurise123!

# APIs de paiement
ORANGE_MONEY_MERCHANT_KEY=votre_cle_production
MTN_MOMO_SUBSCRIPTION_KEY=votre_cle_mtn
MTN_MOMO_USER_ID=votre_user_id
MTN_MOMO_API_KEY=votre_api_key

# Email SMTP
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USERNAME=votre_email@gmail.com
SMTP_PASSWORD=votre_mot_de_passe_app

# Sécurité
APP_ENV=production
APP_DEBUG=false
```

### 3. Firewall et Sécurité

```bash
# Configuration UFW
ufw allow ssh
ufw allow 'Apache Full'
ufw enable

# Fail2Ban pour protection brute force
apt install fail2ban -y
systemctl enable fail2ban
systemctl start fail2ban
```

---

## 📊 Monitoring et Maintenance

### 1. Logs Apache

```bash
# Surveiller les logs
tail -f /var/log/apache2/job-access_access.log
tail -f /var/log/apache2/job-access_error.log

# Rotation des logs
nano /etc/logrotate.d/job-access
```

### 2. Sauvegarde Automatique

```bash
# Script de sauvegarde
nano /usr/local/bin/backup-job-access.sh
```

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

```bash
# Rendre exécutable
chmod +x /usr/local/bin/backup-job-access.sh

# Crontab pour sauvegarde quotidienne
crontab -e
0 2 * * * /usr/local/bin/backup-job-access.sh
```

### 3. Monitoring Performance

```bash
# Installation outils monitoring
apt install htop iotop nethogs -y

# Surveillance MySQL
apt install mytop -y
```

---

## 🌐 Configuration DNS

### 1. Enregistrements DNS

Chez votre registraire de domaine :
```
Type    Nom                 Valeur
A       job-access.cm       IP_DU_SERVEUR
A       www.job-access.cm   IP_DU_SERVEUR
CNAME   api.job-access.cm   job-access.cm
```

### 2. Test de Configuration

```bash
# Test DNS
nslookup job-access.cm
dig job-access.cm

# Test SSL
openssl s_client -connect job-access.cm:443 -servername job-access.cm
```

---

## ✅ Checklist Déploiement

- [ ] Serveur configuré avec LAMP
- [ ] Certificat SSL Let's Encrypt installé
- [ ] Base de données importée
- [ ] Variables d'environnement configurées
- [ ] Permissions fichiers correctes
- [ ] Firewall activé
- [ ] Sauvegardes automatiques
- [ ] DNS configuré
- [ ] Tests de fonctionnement
- [ ] Monitoring en place

---

## 🆘 Dépannage

### Erreurs Communes

**500 Internal Server Error :**
```bash
# Vérifier les logs
tail -f /var/log/apache2/error.log

# Vérifier permissions
ls -la /var/www/job-access/
```

**Problème SSL :**
```bash
# Renouveler certificat
certbot renew

# Vérifier configuration
apache2ctl configtest
```

**Base de données inaccessible :**
```bash
# Vérifier statut MySQL
systemctl status mysql

# Tester connexion
mysql -u jobaccess -p job_access
```
