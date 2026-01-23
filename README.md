# Endurance Labs Campaign Manager

Application SaaS multi-tenant pour piloter des campagnes marketing et suivre leurs performances via le tracking de liens Bitly.

## 🚀 Démarrage Rapide

### Prérequis

- Docker & Docker Compose
- Git

### Installation

```bash
# Démarrer l'environnement Docker
docker compose up --wait

# Installer les dépendances PHP
docker compose exec php composer install

# Créer la base de données et exécuter les migrations
docker compose exec php bin/console doctrine:database:create --if-not-exists
docker compose exec php bin/console doctrine:migrations:migrate -n

# Charger les fixtures de développement
docker compose exec php bin/console doctrine:fixtures:load -n
```

### Accès à l'application

- **API** : http://localhost
- **Documentation API** : http://localhost/docs
- **Frontend Admin** : http://localhost:3000/admin (après `cd pwa && pnpm install && pnpm dev`)

### Comptes de test

Après chargement des fixtures :

| Rôle | Email | Description |
|------|-------|-------------|
| Super Admin | admin@endurance-labs.fr | Accès complet à toutes les entreprises |
| Client Demo | demo@demo.com | Accès à "Demo Company" uniquement |

## 📁 Structure du Projet

```
endurance-labs-campaign-manager/
├── api/                    # Backend Symfony + API Platform
│   ├── src/
│   │   ├── Entity/        # Entités (Company, User, Campaign, Channel, Click, Settings)
│   │   ├── Service/       # Services (BitlyService, BrevoService)
│   │   ├── State/         # State Processors (ChannelPersistProcessor)
│   │   ├── Doctrine/      # Extensions Doctrine (TenantExtension)
│   │   └── DataFixtures/  # Fixtures & Factories
│   └── tests/             # Tests PHPUnit
├── pwa/                    # Frontend Next.js + React Admin
│   ├── app/               # Pages Next.js
│   └── components/        # Composants React
└── docs/                   # Documentation
```

## 🏗️ Architecture Technique

### Backend

- **Framework** : Symfony 7.3
- **API** : API Platform 4.2.12 (JSON-LD/Hydra)
- **ORM** : Doctrine 3.5
- **Base de données** : PostgreSQL 16
- **Authentification** : OIDC (Keycloak)

### Frontend

- **Framework** : Next.js 15
- **Admin** : React Admin 5.7
- **Design** : Tailwind CSS + shadcn/ui
- **Package Manager** : pnpm

### Intégrations

- **Bitly API** : Création de liens courts et tracking des clics
- **Brevo API** : Emails transactionnels (2FA, invitations, notifications)

## 📊 Modèle de Données

```
Company (Entreprise)
  └── Users (Utilisateurs)
  └── Campaigns (Campagnes)
        └── Channels (Canaux / Bitlinks)
              └── Clicks (Clics historisés)

Settings (Configuration globale)
```

## 🔧 Commandes Utiles

### Backend

```bash
# Générer une migration
docker compose exec php bin/console doctrine:migrations:diff --formatted

# Exécuter les migrations
docker compose exec php bin/console doctrine:migrations:migrate -n

# Charger les fixtures
docker compose exec php bin/console doctrine:fixtures:load -n

# Exécuter les tests
docker compose exec php bin/console --env=test doctrine:database:create --if-not-exists
docker compose exec php bin/console --env=test doctrine:schema:create
docker compose exec php vendor/bin/phpunit

# Vérifier la qualité du code
docker compose exec php vendor/bin/phpstan analyse
docker compose exec php vendor/bin/php-cs-fixer fix --dry-run
```

### Frontend

```bash
# Depuis le dossier pwa/
pnpm install        # Installer les dépendances
pnpm dev            # Démarrer le serveur de développement
pnpm build          # Build de production
pnpm lint           # Linter le code
```

## 🔑 Configuration des API Keys

### Option 1 : Via l'API

```bash
# Créer les settings initiales
curl -X POST http://localhost/settings \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/ld+json" \
  -d '{
    "instanceName": "Endurance Labs Campaign Manager",
    "bitlyApiKey": "YOUR_BITLY_API_KEY",
    "brevoApiKey": "YOUR_BREVO_API_KEY"
  }'
```

### Option 2 : Directement en base de données

```sql
INSERT INTO settings (instance_name, bitly_api_key, brevo_api_key, maintenance_mode, created_at, updated_at)
VALUES ('Endurance Labs Campaign Manager', 'YOUR_BITLY_API_KEY', 'YOUR_BREVO_API_KEY', false, NOW(), NOW());
```

## 📖 Documentation Complète

- **Guide du développeur** : [CLAUDE.md](./CLAUDE.md)
- **Roadmap du projet** : [docs/ROADMAP.md](./docs/ROADMAP.md)
- **Brief projet** : [docs/Brief Projet Endurance Labs Campaign Manager.pdf](./docs/Brief%20Projet%20Endurance%20Labs%20Campaign%20Manager.pdf)

## 🧪 Tests

```bash
# Tests unitaires
docker compose exec php vendor/bin/phpunit tests/Service/
docker compose exec php vendor/bin/phpunit tests/State/

# Tests API
docker compose exec php vendor/bin/phpunit tests/Api/

# Tous les tests
docker compose exec php vendor/bin/phpunit
```

## 🏷️ Fonctionnalités V1

### Espace Client

- ✅ Authentification OIDC + 2FA par email
- ✅ Liste des campagnes avec KPIs
- ✅ Détail campagne avec graphiques
- ✅ Drill-down par canal (Bitlink)
- ✅ Filtrage par période (DateRangePicker)
- ✅ Profil utilisateur

### Espace Super-Admin

- ✅ CRUD entreprises clientes
- ✅ Gestion des utilisateurs (invitations, rôles)
- ✅ Gestion des campagnes
- ✅ Attribution des Bitlinks
- ✅ Configuration globale (API keys, maintenance)

### Architecture

- ✅ Multi-tenant avec isolation des données
- ✅ Création automatique des Bitlinks
- ✅ Synchronisation périodique des clics (120 jours Bitly)
- ✅ Historisation locale permanente
- ✅ Emails transactionnels via Brevo

## 🤝 Contribution

1. Créer une branche depuis `4.2`
2. Développer la fonctionnalité
3. Écrire les tests
4. Créer une Pull Request

## 📝 License

Propriétaire - Endurance Labs

---

**Version** : 1.0.0
**Dernière mise à jour** : Janvier 2026
