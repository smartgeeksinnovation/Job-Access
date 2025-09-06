# Job-Access - Réseau Social Professionnel Camerounais

**Smart-Geeks-Innovation 2025**

## Description

Job-Access est une plateforme de réseau social professionnel spécialement conçue pour le marché camerounais. Elle connecte les chercheurs d'emploi, freelances, PME et grandes entreprises dans un écosystème numérique moderne et sécurisé.

## Structure du Projet

```
Job-Access/
├── frontend/                 # Interface utilisateur
│   ├── assets/
│   │   ├── css/             # Feuilles de style
│   │   └── js/              # Scripts JavaScript
│   ├── index.html           # Page d'accueil
│   ├── login.html           # Page de connexion
│   ├── register.html        # Page d'inscription
│   ├── dashboard.html       # Tableau de bord
│   ├── profile.html         # Page de profil
│   ├── about.html           # Page à propos
│   └── contact.html         # Page de contact
├── backend/                 # API et logique serveur
│   ├── api/
│   │   ├── auth/           # Authentification
│   │   ├── config/         # Configuration
│   │   ├── dashboard/      # Statistiques
│   │   ├── feed/           # Fil d'actualité
│   │   ├── messages/       # Messagerie
│   │   ├── notifications/  # Notifications
│   │   ├── payments/       # Paiements
│   │   ├── posts/          # Publications
│   │   ├── premium/        # Abonnements
│   │   ├── profile/        # Profils
│   │   ├── security/       # Sécurité
│   │   └── upload/         # Téléchargements
│   └── database/           # Scripts SQL
├── images/                 # Ressources images
├── uploads/                # Fichiers téléchargés
├── cache/                  # Cache système
├── logs/                   # Journaux système
└── docs/                   # Documentation
```

## Technologies Utilisées

### Frontend
- **HTML5** - Structure des pages
- **CSS3** - Styles et animations
- **Bootstrap 5** - Framework CSS responsive
- **JavaScript (ES6+)** - Interactivité
- **jQuery** - Manipulation DOM
- **FontAwesome** - Icônes
- **Chart.js** - Graphiques

### Backend
- **PHP 8+** - Langage serveur
- **MySQL** - Base de données
- **PDO** - Accès aux données
- **JWT** - Authentification
- **PHPMailer** - Envoi d'emails

### Paiements
- **Orange Money API** - Paiements mobile
- **MTN Mobile Money API** - Paiements mobile
- **Visa/Mastercard** (à venir)

## Installation

### Prérequis
- XAMPP/WAMP/LAMP avec PHP 8.0+
- MySQL 5.7+
- Composer (optionnel)

### Étapes d'installation

1. **Cloner le projet**
   ```bash
   git clone https://github.com/smart-geeks-innovation/job-access.git
   cd job-access
   ```

2. **Configuration de la base de données**
   - Créer une base de données MySQL nommée `job_access`
   - Importer le fichier `backend/database/job_access.sql`

3. **Configuration de l'environnement**
   - Copier `backend/api/config/env.example.php` vers `backend/api/config/env.php`
   - Modifier les paramètres de connexion à la base de données
   - Configurer les clés API des services de paiement

4. **Permissions des dossiers**
   ```bash
   chmod 755 uploads/
   chmod 755 cache/
   chmod 755 logs/
   ```

5. **Accès à l'application**
   - Frontend: `http://localhost/Job-Access/frontend/`
   - API: `http://localhost/Job-Access/backend/api/`

## Fonctionnalités

### Authentification
- ✅ Inscription sécurisée avec vérification email
- ✅ Connexion avec protection contre les attaques par force brute
- ✅ Récupération de mot de passe
- ✅ Sessions sécurisées avec tokens CSRF

### Profils Utilisateur
- ✅ Profils personnalisables avec photo
- ✅ Gestion des expériences professionnelles
- ✅ Système de compétences avec niveaux
- ✅ Portfolio de projets
- ✅ Informations de contact

### Réseau Social
- ✅ Publications avec texte, images et vidéos
- ✅ Système de likes et commentaires
- ✅ Messagerie interne sécurisée
- ✅ Notifications en temps réel
- ✅ Suggestions de connexions

### Système Premium
- ✅ Abonnements (500 FCFA/semaine, 2000 FCFA/mois, 15000 FCFA/an)
- ✅ Paiements Orange Money et MTN Mobile Money
- ✅ Fonctionnalités avancées pour les membres premium
- ✅ Gestion des factures et historique

### Sécurité
- ✅ Protection CSRF sur toutes les requêtes
- ✅ Validation et sanitisation des données
- ✅ Hashage sécurisé des mots de passe
- ✅ Protection contre les injections SQL
- ✅ Rate limiting sur les API
- ✅ Logs de sécurité

## Configuration des Paiements

### Orange Money
1. Créer un compte développeur sur [Orange Developer](https://developer.orange.com/)
2. Obtenir les clés API (Client ID, Client Secret, Merchant Key)
3. Configurer les webhooks pour les notifications de paiement

### MTN Mobile Money
1. S'inscrire sur [MTN MoMo Developer Portal](https://momodeveloper.mtn.com/)
2. Créer une application et obtenir les clés API
3. Configurer l'environnement sandbox/production

## Déploiement

### Environnement de développement
- Utiliser XAMPP/WAMP sur localhost
- Activer les logs d'erreur pour le débogage
- Utiliser les API sandbox pour les paiements

### Production
- Configurer HTTPS obligatoire
- Désactiver l'affichage des erreurs
- Utiliser les API de production pour les paiements
- Configurer les sauvegardes automatiques
- Mettre en place la surveillance des logs

Voir les guides détaillés dans le dossier `docs/`:
- [Guide de déploiement](docs/README_DEPLOIEMENT.md)
- [Configuration HTTPS](docs/GUIDE_DEPLOIEMENT_HTTPS.md)

## API Endpoints

### Authentification
- `POST /backend/api/auth/register.php` - Inscription
- `POST /backend/api/auth/login.php` - Connexion
- `POST /backend/api/auth/logout.php` - Déconnexion
- `POST /backend/api/auth/verify-email.php` - Vérification email

### Profils
- `GET /backend/api/profile/get.php` - Obtenir le profil
- `POST /backend/api/profile/update.php` - Mettre à jour le profil
- `POST /backend/api/profile/experience.php` - Gérer les expériences
- `POST /backend/api/profile/skill.php` - Gérer les compétences

### Publications
- `GET /backend/api/feed/index.php` - Fil d'actualité
- `POST /backend/api/posts/create.php` - Créer une publication
- `POST /backend/api/posts/like.php` - Aimer une publication

### Paiements
- `POST /backend/api/payments/orange-money.php` - Paiement Orange Money
- `POST /backend/api/payments/mtn-momo.php` - Paiement MTN MoMo
- `POST /backend/api/payments/webhook.php` - Webhooks de paiement

## Tests

### Tests manuels
1. Tester l'inscription et la connexion
2. Vérifier les fonctionnalités du profil
3. Tester les publications et interactions
4. Valider les paiements en mode sandbox

### Tests automatisés (à venir)
- Tests unitaires PHP avec PHPUnit
- Tests d'intégration API
- Tests de sécurité

## Contribution

1. Fork le projet
2. Créer une branche feature (`git checkout -b feature/nouvelle-fonctionnalite`)
3. Commit les changements (`git commit -am 'Ajout nouvelle fonctionnalité'`)
4. Push vers la branche (`git push origin feature/nouvelle-fonctionnalite`)
5. Créer une Pull Request

## Licence

Ce projet est sous licence MIT. Voir le fichier [LICENSE](LICENSE) pour plus de détails.

## Support

Pour toute question ou problème:
- Email: support@smart-geeks-innovation.com
- Téléphone: +237 6XX XXX XXX
- Documentation: [docs/](docs/)

## Roadmap

### Version 1.1 (Q2 2025)
- [ ] Application mobile (React Native)
- [ ] Système de recommandations IA
- [ ] Intégration Visa/Mastercard
- [ ] Chat vidéo intégré

### Version 1.2 (Q3 2025)
- [ ] Marketplace de services
- [ ] Système de formation en ligne
- [ ] Analytics avancées
- [ ] API publique pour développeurs

---

**Développé avec ❤️ par Smart-Geeks-Innovation pour le Cameroun**
