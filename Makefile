# Endurance Labs Campaign Manager - Makefile
# ===================================
# Raccourcis pour les commandes de développement et déploiement
#
# Usage: make [target]
# Ex: make install, make test, make up

.DEFAULT_GOAL := help
.PHONY: help

# Variables
DOCKER_COMPOSE = docker compose
DOCKER_EXEC_PHP = $(DOCKER_COMPOSE) exec php
DOCKER_EXEC_DB = $(DOCKER_COMPOSE) exec database
CONSOLE = $(DOCKER_EXEC_PHP) bin/console
COMPOSER = $(DOCKER_EXEC_PHP) composer
PHPUNIT = $(DOCKER_EXEC_PHP) vendor/bin/phpunit
PHPSTAN = $(DOCKER_EXEC_PHP) vendor/bin/phpstan
PHP_CS_FIXER = $(DOCKER_EXEC_PHP) vendor/bin/php-cs-fixer

# Frontend
PNPM = cd pwa && pnpm

##
## 🚀 Installation & Setup
## ----------------------

install: ## Installation complète du projet
	@echo "📦 Installation de Endurance Labs Campaign Manager..."
	@make docker-build
	@make composer-install
	@make db-create
	@make db-migrate
	@make db-fixtures
	@make pwa-install
	@echo "✅ Installation terminée!"
	@echo "🌐 API disponible sur http://localhost"
	@echo "🌐 PWA disponible sur http://localhost:3000"

setup: install ## Alias pour 'make install'

##
## 🐳 Docker
## ---------

up: ## Démarrer tous les containers
	$(DOCKER_COMPOSE) up -d --wait

down: ## Arrêter tous les containers
	$(DOCKER_COMPOSE) down

restart: ## Redémarrer tous les containers
	@make down
	@make up

stop: ## Arrêter tous les containers sans les supprimer
	$(DOCKER_COMPOSE) stop

start: ## Démarrer les containers existants
	$(DOCKER_COMPOSE) start

docker-build: ## Builder les images Docker
	$(DOCKER_COMPOSE) build --pull

docker-rebuild: ## Rebuilder les images Docker (sans cache)
	$(DOCKER_COMPOSE) build --pull --no-cache

logs: ## Afficher les logs de tous les services
	$(DOCKER_COMPOSE) logs -f

logs-php: ## Afficher les logs du service PHP
	$(DOCKER_COMPOSE) logs -f php

logs-db: ## Afficher les logs de la base de données
	$(DOCKER_COMPOSE) logs -f database

logs-pwa: ## Afficher les logs du frontend PWA
	$(DOCKER_COMPOSE) logs -f pwa

ps: ## Lister les containers en cours d'exécution
	$(DOCKER_COMPOSE) ps

##
## 📦 Composer & Dépendances
## -------------------------

composer-install: ## Installer les dépendances PHP
	$(COMPOSER) install

composer-update: ## Mettre à jour les dépendances PHP
	$(COMPOSER) update

composer-require: ## Installer un package (ex: make composer-require PACKAGE=vendor/package)
	$(COMPOSER) require $(PACKAGE)

composer-dump: ## Regénérer l'autoloader optimisé
	$(COMPOSER) dump-autoload --optimize

##
## 🗄️ Base de Données
## -------------------

db-create: ## Créer la base de données
	$(CONSOLE) doctrine:database:create --if-not-exists

db-drop: ## Supprimer la base de données (⚠️ ATTENTION)
	$(CONSOLE) doctrine:database:drop --force --if-exists

db-migrate: ## Exécuter les migrations
	$(CONSOLE) doctrine:migrations:migrate --no-interaction

db-migration-create: ## Créer une nouvelle migration
	$(CONSOLE) make:migration

db-migration-diff: ## Générer une migration automatiquement
	$(CONSOLE) doctrine:migrations:diff

db-fixtures: ## Charger les fixtures de test
	$(CONSOLE) doctrine:fixtures:load --no-interaction

db-reset: ## Reset complet de la DB (drop, create, migrate, fixtures)
	@echo "⚠️  Reset complet de la base de données..."
	@make db-drop
	@make db-create
	@make db-migrate
	@make db-fixtures
	@echo "✅ Base de données réinitialisée!"

db-validate: ## Valider le schéma Doctrine
	$(CONSOLE) doctrine:schema:validate

db-backup: ## Créer un backup de la base de données
	@mkdir -p backups
	$(DOCKER_EXEC_DB) pg_dump -U app endurance-labs_campaign_manager | gzip > backups/backup_$(shell date +%Y%m%d_%H%M%S).sql.gz
	@echo "✅ Backup créé dans backups/"

db-shell: ## Ouvrir un shell PostgreSQL
	$(DOCKER_EXEC_DB) psql -U app -d endurance-labs_campaign_manager

##
## 🔄 Bitly Synchronisation
## ------------------------

bitly-sync: ## Synchroniser tous les clics Bitly (30 derniers jours)
	$(CONSOLE) bitly:sync

bitly-sync-all: ## Synchroniser tous les clics Bitly (historique complet)
	$(CONSOLE) bitly:sync --all

bitly-sync-campaign: ## Synchroniser une campagne spécifique (ex: make bitly-sync-campaign ID=1)
	$(CONSOLE) bitly:sync --campaign=$(ID)

bitly-sync-days: ## Synchroniser N derniers jours (ex: make bitly-sync-days DAYS=7)
	$(CONSOLE) bitly:sync --days=$(DAYS)

##
## ✅ Tests
## --------

test: ## Exécuter tous les tests
	$(PHPUNIT)

test-unit: ## Exécuter uniquement les tests unitaires
	$(PHPUNIT) --testsuite=Unit

test-api: ## Exécuter uniquement les tests API
	$(PHPUNIT) --testsuite=Functional

test-coverage: ## Exécuter les tests avec couverture de code
	$(PHPUNIT) --coverage-html coverage

test-filter: ## Exécuter un test spécifique (ex: make test-filter FILTER=testUserCanLogin)
	$(PHPUNIT) --filter=$(FILTER)

test-file: ## Exécuter un fichier de test (ex: make test-file FILE=tests/Api/Admin/CompanyTest.php)
	$(PHPUNIT) $(FILE)

test-watch: ## Mode watch pour les tests (relance auto)
	$(PHPUNIT) --testdox --watch

##
## 🔍 Qualité de Code
## ------------------

phpstan: ## Analyser le code avec PHPStan
	$(PHPSTAN) analyse

phpstan-baseline: ## Générer le baseline PHPStan
	$(PHPSTAN) analyse --generate-baseline

cs-check: ## Vérifier le style de code (dry-run)
	$(PHP_CS_FIXER) fix --dry-run --diff

cs-fix: ## Corriger automatiquement le style de code
	$(PHP_CS_FIXER) fix

lint: ## Linter le code PHP
	$(DOCKER_EXEC_PHP) php -l bin/console
	$(CONSOLE) lint:container
	$(CONSOLE) lint:yaml config
	$(CONSOLE) lint:twig templates

qa: ## Exécuter tous les contrôles qualité
	@echo "🔍 Analyse qualité du code..."
	@make lint
	@make phpstan
	@make cs-check
	@make test
	@echo "✅ Tous les contrôles sont passés!"

##
## 🧹 Cache & Optimization
## -----------------------

cache-clear: ## Vider le cache Symfony
	$(CONSOLE) cache:clear

cache-warmup: ## Préchauffer le cache
	$(CONSOLE) cache:warmup

cache-pool-clear: ## Vider tous les pools de cache
	$(CONSOLE) cache:pool:clear cache.global_clearer

cc: cache-clear ## Alias pour cache-clear

##
## 🎨 Frontend (PWA)
## -----------------

pwa-install: ## Installer les dépendances frontend
	$(PNPM) install

pwa-dev: ## Démarrer le serveur de développement Next.js
	$(PNPM) dev

pwa-build: ## Builder le frontend pour production
	$(PNPM) build

pwa-start: ## Démarrer le frontend en mode production
	$(PNPM) start

pwa-lint: ## Linter le code frontend
	$(PNPM) lint

pwa-type-check: ## Vérifier les types TypeScript
	$(PNPM) type-check

pwa-test: ## Exécuter les tests frontend
	$(PNPM) test

##
## 📊 Messenger & Workers
## ----------------------

messenger-consume: ## Consommer les messages async
	$(CONSOLE) messenger:consume async -vv

messenger-consume-scheduler: ## Consommer les messages du scheduler
	$(CONSOLE) messenger:consume scheduler_bitly_sync -vv

messenger-failed: ## Lister les messages en échec
	$(CONSOLE) messenger:failed:show

messenger-retry: ## Réessayer les messages en échec
	$(CONSOLE) messenger:failed:retry

messenger-stats: ## Statistiques des messages
	$(CONSOLE) messenger:stats

##
## 🛠️ Utilitaires Symfony
## -----------------------

console: ## Ouvrir la console Symfony interactive
	$(CONSOLE)

debug-router: ## Afficher toutes les routes
	$(CONSOLE) debug:router

debug-container: ## Afficher les services du container
	$(CONSOLE) debug:container

debug-config: ## Afficher la configuration (ex: make debug-config BUNDLE=doctrine)
	$(CONSOLE) debug:config $(BUNDLE)

make-entity: ## Créer une nouvelle entité
	$(CONSOLE) make:entity

make-controller: ## Créer un nouveau contrôleur
	$(CONSOLE) make:controller

bash: ## Ouvrir un shell dans le container PHP
	$(DOCKER_EXEC_PHP) bash

bash-db: ## Ouvrir un shell dans le container database
	$(DOCKER_COMPOSE) exec database bash

##
## 🔐 Sécurité & Settings
## ----------------------

settings-init: ## Initialiser les settings de l'application
	$(CONSOLE) app:init-settings

check-security: ## Vérifier les vulnérabilités de sécurité
	$(COMPOSER) audit

##
## 📝 Documentation
## ----------------

api-doc: ## Ouvrir la documentation API (Swagger)
	@echo "📖 Documentation API disponible sur:"
	@echo "   http://localhost/docs"

readme: ## Afficher le README
	@cat README.md

deployment-doc: ## Afficher le guide de déploiement
	@cat docs/DEPLOYMENT.md

##
## 🚢 Production
## -------------

deploy-check: ## Vérifier que l'app est prête pour le déploiement
	@echo "🔍 Vérification pré-déploiement..."
	@make qa
	@make db-validate
	@echo "✅ Application prête pour le déploiement!"

prod-build: ## Builder pour production
	$(DOCKER_COMPOSE) -f docker-compose.yml -f docker-compose.prod.yml build

prod-up: ## Démarrer en mode production
	$(DOCKER_COMPOSE) -f docker-compose.yml -f docker-compose.prod.yml up -d

prod-logs: ## Logs production
	$(DOCKER_COMPOSE) -f docker-compose.yml -f docker-compose.prod.yml logs -f

##
## 🆘 Help
## -------

help: ## Afficher cette aide
	@echo ""
	@echo "╔══════════════════════════════════════════════════════════════╗"
	@echo "║         Endurance Labs Campaign Manager - Makefile Help              ║"
	@echo "╚══════════════════════════════════════════════════════════════╝"
	@echo ""
	@grep -E '(^[a-zA-Z_-]+:.*?##.*$$)|(^##)' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[32m%-30s\033[0m %s\n", $$1, $$2}' | sed -e 's/\[32m##/[33m/'
	@echo ""
	@echo "📚 Documentation complète:"
	@echo "   - README.md : Documentation générale"
	@echo "   - CLAUDE.md : Guide développeur & architecture"
	@echo "   - docs/DEPLOYMENT.md : Guide de déploiement production"
	@echo ""
	@echo "💡 Exemples d'utilisation:"
	@echo "   make install              # Installation complète du projet"
	@echo "   make up                   # Démarrer l'environnement Docker"
	@echo "   make test                 # Exécuter tous les tests"
	@echo "   make bitly-sync          # Synchroniser les clics Bitly"
	@echo "   make db-reset            # Reset complet de la base"
	@echo ""
