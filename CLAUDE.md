# CLAUDE.md

Ce fichier fournit des directives à Claude Code pour travailler sur ce dépôt.

## Vue d'Ensemble du Projet

**Campaign Manager** est une application SaaS multi-tenant de gestion de campagnes marketing avec tracking Bitly.

### Stack Technique

- **Backend**: Symfony 7.3 + API Platform 4.2.12
- **Frontend**: Next.js 15 + React Admin 5.7 + Tailwind CSS + shadcn/ui
- **Base de données**: PostgreSQL 16
- **ORM**: Doctrine 3.5
- **Tests**: PHPUnit 12
- **Intégrations**: Bitly API, Brevo (emails)

### Architecture DDD + Sylius

Le backend suit une **architecture Domain-Driven Design (DDD)** avec **Sylius Resource Bundle**.

**Pattern inspiré de**: https://github.com/AlexandreBulete/ddd-sylius-bundle

#### Structure par Bounded Context

```
api/src/
├── Tenant/                      # Company + User management
│   ├── Domain/Model/            # Entités + Value Objects
│   ├── Application/Command/     # Use Cases (CQRS)
│   └── Infrastructure/          # Doctrine, Sylius, API Platform
├── CampaignManagement/          # Campaign + Channel + Workflow
├── Analytics/                   # Click tracking + Stats + Events
├── Bitly/                       # Anticorruption Layer (Hexagonal)
└── Settings/                    # Singleton configuration
```

### Statut Migration (2026-01-18)

✅ **Migration DDD Complete - Production Ready**

- **88 commits** sur `feature/ddd-sylius`
- **683 tests passing** (1,550 assertions) - 100%
- **5 Bounded Contexts** implémentés
- **15+ Value Objects** type-safe
- **CQRS** pattern appliqué
- **Event-Driven** (4 events + 4 subscribers)
- **Async processing** (Symfony Messenger)
- **Symfony Workflow** integration
- **Zero breaking changes** - 100% backward compatible

## Bounded Contexts

### 1. Tenant Context (Company + User)

**Responsabilités**: Gestion multi-tenant, utilisateurs, authentification OIDC.

**Entités**:
- `Company`: Entreprise cliente (tenant)
- `User`: Utilisateur avec rôles (Client, Super-Admin)

**Value Objects**:
- `CompanyName`: Validation nom entreprise
- `Email`: Validation RFC 5322 + normalisation
- `PhoneNumber`: Format E.164 international
- `UserRole`: Enum rôles (OIDC_USER, OIDC_SUPER_ADMIN)

**Routes API**:
```
GET/POST/PUT/DELETE  /admin/companies
GET/POST/PUT/DELETE  /admin/users
```

**Tests**: 22/22 passing ✅

### 2. CampaignManagement Context (Campaign + Channel + Workflow)

**Responsabilités**: Gestion campagnes marketing, canaux de diffusion, workflow de statut.

**Entités**:
- `Campaign`: Campagne marketing
- `Channel`: Canal de diffusion (LinkedIn, Email, etc.) avec Bitlink

**Value Objects**:
- `CampaignStatus`: Enum (draft, active, paused, completed, archived)
- `ChannelType`: Enum (social_media, email, web, qr_code, sms)
- `DateRange`: Validation période campagne
- `Bitlink`: Validation format bit.ly/xxxxx

**Symfony Workflow - State Machine**:
```
draft → [publish] → active → [pause] → paused → [resume] → active
                      ↓
                  [complete] → completed → [archive] → archived
                                  ↓
                              [reactivate] → active
```

**Guards** (Business Rules):
- Cannot publish without channels
- Cannot publish without start date
- Cannot complete without end date

**Routes API**:
```
GET/POST/PUT/DELETE  /admin/campaigns
GET/POST/PUT/DELETE  /admin/channels
POST /campaigns/{id}/apply-transition      # Workflow transitions
POST /admin/campaigns/{id}/duplicate       # Duplication
```

**Custom Operations**:
- **Duplicate Campaign**: Copie campagne + canaux (optionnel)
- **Apply Transition**: Applique transitions workflow via API

**Tests**: 28/28 passing ✅

### 3. Analytics Context (Click Tracking + Stats + Events)

**Responsabilités**: Tracking clics Bitly, statistiques, événements domaine.

**Entités**:
- `Click`: Historique clics (synchronisé depuis Bitly)
- `SyncLog`: Logs synchronisation

**Value Objects**:
- `Country`: Validation ISO 3166-1 alpha-2
- `ClickCount`: Validation >= 0, opérations agrégation

**CQRS Query Handlers**:
- `GetCampaignStats`: Stats campagne avec date range
- `GetTopPerformingChannels`: Classement canaux par clics

**Domain Events**:
- `ClickRecorded`: Émis lors enregistrement clic
- `ClickThresholdReached`: Émis au franchissement seuils (1K, 5K, 10K, etc.)

**Event Subscribers**:
- `ClickRecordedSubscriber`: Logging, future cache invalidation
- `ClickThresholdReachedSubscriber`: Logging, future email notifications

**Routes API**:
```
GET /campaign-stats/{id}           # Stats campagne
GET /channel-stats/{id}            # Stats canal
GET /dashboard/stats               # Stats dashboard global
POST /admin/bitly/sync             # Synchronisation manuelle
```

**Async Processing** (Symfony Messenger):
- `SyncBitlyClicksMessage`: Message asynchrone
- `SyncBitlyClicksMessageHandler`: Traitement background
- Transport Doctrine (queue `messenger_messages`)

**Tests**: 74/74 passing ✅

### 4. Bitly Context (Anticorruption Layer - Hexagonal)

**Responsabilités**: Isolation complète API Bitly, transformation données externes.

**Architecture Hexagonale (Ports & Adapters)**:

**Port (Interface)**:
```php
interface BitlyGatewayInterface {
    public function createShortLink(LongUrl $url): BitlyLink;
    public function getClickStats(BitlyLink $link, ...): ClickStats;
    public function verifyBitlink(BitlyLink $link): bool;
}
```

**Adapter (Implémentation)**:
```php
class HttpBitlyGateway implements BitlyGatewayInterface {
    // Symfony HttpClient
    // Transformation réponse API → Value Objects
    // Gestion erreurs HTTP (401, 403, 429, 5xx)
}
```

**Value Objects**:
- `BitlyLink`: Validation format bit.ly/xxxxx
- `LongUrl`: Validation http/https
- `ClickStats`: Encapsulation réponse API
- `BitlyApiKey`: Masking sécurisé

**Exceptions Domain**:
- `BitlyApiException`: Erreurs API
- `InvalidUrlException`: URL invalide
- `BitlinkNotFoundException`: Bitlink introuvable

**Avantages ACL**:
- ✅ Domain indépendant API Bitly
- ✅ Facilite swap provider (Rebrandly, TinyURL)
- ✅ Testable sans appels API réels
- ✅ Type Safety (Value Objects vs primitives)

**Tests**: 57/57 passing ✅

### 5. Settings Context (Singleton Configuration)

**Responsabilités**: Configuration globale plateforme (clés API, maintenance mode).

**Entité**:
- `Settings`: Singleton (une seule instance en base)

**Value Objects**:
- `InstanceName`: Validation nom instance
- `MaintenanceMode`: État + message maintenance

**Pattern Singleton Repository**:
```php
interface SettingsRepositoryInterface {
    public function getInstance(): SettingsInterface;  // Auto-init si inexistant
}
```

**Routes API**:
```
GET/PUT  /admin/settings/{id}      # ROLE_SUPER_ADMIN uniquement
```

**Sécurité API Keys**:
- 🔒 **Write-only**: Clés API jamais exposées en GET
- 🔒 **Boolean flags**: `hasBitlyApiKey` / `hasBrevoApiKey` (lecture seule)

**Tests**: 40/40 passing ✅

## Commandes Essentielles

### Docker & Base de Données

```bash
# Démarrer environnement
docker compose up --wait

# Installer dépendances
docker compose exec php composer install

# Migrations
docker compose exec php bin/console doctrine:migrations:migrate

# Fixtures
docker compose exec php bin/console doctrine:fixtures:load
```

### Tests PHPUnit

```bash
# Tous les tests (683 tests)
vendor/bin/phpunit

# Test suite spécifique
vendor/bin/phpunit --testsuite=Unit
vendor/bin/phpunit tests/Analytics/

# Coverage
vendor/bin/phpunit --coverage-html coverage/
```

### Sylius Resource Bundle

```bash
# Vérifier config Sylius
php bin/console debug:config sylius_resource

# Routes générées
php bin/console debug:router | grep -E "(companies|users|campaigns|channels)"

# Valider schéma Doctrine
php bin/console doctrine:schema:validate
```

### Symfony Messenger (Async)

```bash
# Démarrer worker async
php bin/console messenger:consume async -vv

# Statistiques queues
php bin/console messenger:stats

# Traiter messages échecs
php bin/console messenger:failed:retry
```

### Symfony Workflow

```bash
# Visualiser workflow
php bin/console workflow:dump campaign_status | dot -Tpng -o campaign_workflow.png

# Debug workflow config
php bin/console debug:config framework workflows
```

### Synchronisation Bitly

```bash
# Tous canaux (30 derniers jours)
php bin/console app:sync-bitly-clicks

# Canal spécifique
php bin/console app:sync-bitly-clicks --channel-id=123

# Période personnalisée
php bin/console app:sync-bitly-clicks --start-date=2024-01-01 --end-date=2024-01-31
```

## Patterns DDD Clés

### 1. Value Objects Pattern

**Principe**: Encapsuler concepts métier avec validation et immutabilité.

**Exemple - CampaignStatus**:
```php
final readonly class CampaignStatus implements \Stringable {
    public const DRAFT = 'draft';
    public const ACTIVE = 'active';
    public const PAUSED = 'paused';

    private function __construct(private string $value) {
        if (!in_array($value, self::VALID_STATUSES, true)) {
            throw new \InvalidArgumentException("Invalid status: $value");
        }
    }

    public static function active(): self { return new self(self::ACTIVE); }
    public function isActive(): bool { return $this->value === self::ACTIVE; }
    public function equals(self $other): bool { return $this->value === $other->value; }
}
```

**Avantages**:
- ✅ Type Safety (compile-time)
- ✅ Validation automatique
- ✅ Immutabilité (`readonly`)
- ✅ Auto-documentation

**Doctrine Custom Type**:
```php
class CampaignStatusType extends Type {
    public function convertToPHPValue($value, AbstractPlatform $platform): ?CampaignStatus {
        return CampaignStatus::fromString($value);
    }

    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string {
        return $value?->getValue();
    }
}
```

### 2. CQRS Pattern

**Principe**: Séparer lectures (Queries) des écritures (Commands).

**Command + Handler**:
```php
// Command (DTO)
final readonly class CreateCampaignCommand {
    public function __construct(
        public string $name,
        public int $companyId,
        public string $status = 'draft'
    ) {}
}

// Handler (Business Logic)
final readonly class CreateCampaignHandler {
    public function __invoke(CreateCampaignCommand $command): CampaignInterface {
        $campaign = Campaign::create(
            CampaignName::fromString($command->name),
            CampaignStatus::fromString($command->status)
        );

        $this->campaignRepository->save($campaign);
        return $campaign;
    }
}
```

**Query + Handler**:
```php
// Query (DTO)
final readonly class GetCampaignStatsQuery {
    public function __construct(
        public int $campaignId,
        public ?\DateTimeImmutable $startDate = null,
        public ?\DateTimeImmutable $endDate = null
    ) {}
}

// Handler (Read Logic)
final readonly class GetCampaignStatsHandler {
    public function __invoke(GetCampaignStatsQuery $query): CampaignStatsResult {
        $campaign = $this->campaignRepository->find($query->campaignId);
        $clicks = $this->clickRepository->findByCampaignAndDateRange(...);

        return new CampaignStatsResult($campaign, $clicks);
    }
}
```

### 3. Event-Driven Architecture

**Principe**: Communication inter-contextes via Domain Events.

**Domain Event**:
```php
final readonly class CampaignCreated extends Event {
    public const NAME = 'campaign_management.campaign.created';

    public function __construct(
        public int $campaignId,
        public string $campaignName,
        public int $companyId,
        public \DateTimeImmutable $createdAt
    ) {}
}
```

**Event Subscriber**:
```php
final readonly class CampaignEventSubscriber implements EventSubscriberInterface {
    public static function getSubscribedEvents(): array {
        return [CampaignCreated::NAME => 'onCampaignCreated'];
    }

    public function onCampaignCreated(CampaignCreated $event): void {
        $this->logger->info('Campaign created', $event->toArray());
        // Future: Send notification, init tracking, etc.
    }
}
```

**Dispatch**:
```php
$event = new CampaignCreated(
    campaignId: $campaign->getId(),
    campaignName: $campaign->getName(),
    companyId: $company->getId(),
    createdAt: new \DateTimeImmutable()
);

$this->eventDispatcher->dispatch($event, CampaignCreated::NAME);
```

### 4. Anticorruption Layer (Hexagonal)

**Principe**: Isoler Domain des APIs externes via Ports & Adapters.

**Structure**:
```
Bitly/
├── Domain/
│   ├── Port/
│   │   └── BitlyGatewayInterface.php     # Port (Interface)
│   └── Model/ValueObject/
│       ├── BitlyLink.php
│       └── ClickStats.php
└── Infrastructure/
    └── Adapter/
        └── HttpBitlyGateway.php          # Adapter (Implémentation)
```

**Avantages**:
- ✅ Domain indépendant API externe
- ✅ Swap facile de provider
- ✅ Testabilité (mock interface)
- ✅ Type Safety

### 5. Symfony Workflow (State Machine)

**Principe**: Gérer cycle de vie avec validation business rules.

**Configuration**:
```yaml
# config/packages/framework.yaml
workflows:
    campaign_status:
        type: 'state_machine'
        marking_store:
            property: 'status'
        places:
            - draft
            - active
            - paused
            - completed
            - archived
        transitions:
            publish:
                from: draft
                to: active
```

**Guard (Business Rule)**:
```php
public function guardPublish(GuardEvent $event): void {
    $campaign = $event->getSubject();

    if ($campaign->getChannels()->isEmpty()) {
        $event->setBlocked(true, 'Cannot publish without channels');
    }
}
```

**Usage**:
```php
if ($this->workflow->can($campaign, 'publish')) {
    $this->workflow->apply($campaign, 'publish');
}
```

## Troubleshooting Critique

### 1. Tests PUT Échouent (422 Unprocessable Entity)

**Symptôme**: Tests PUT retournent 422 "field is required" alors que champ existe.

**Cause**: Différence PUT (full replacement) vs PATCH (partial update).

**Solution**:
```php
// PUT - Inclure TOUS les champs requis
$response = static::createClient()->request('PUT', '/admin/campaigns/1', [
    'json' => [
        'name' => 'Updated Name',
        'company' => '/admin/companies/1',  // ✅ Requis même si inchangé!
        'status' => 'paused',
    ],
]);

// PATCH - Seulement champs modifiés
$response = static::createClient()->request('PATCH', '/admin/campaigns/1', [
    'headers' => ['Content-Type' => 'application/merge-patch+json'],
    'json' => ['status' => 'paused'],  // Seul champ modifié
]);
```

### 2. API Platform 404 avec Workflow

**Symptôme**: Endpoint `/campaigns/{id}/apply-transition` retourne 404.

**Cause**: Service workflow mal référencé (`@workflow.*` au lieu de `@state_machine.*`).

**Solution**:
```yaml
# config/services.yaml
App\CampaignManagement\Application\Command\ApplyCampaignTransition\Handler:
    arguments:
        $campaignStatusStateMachine: '@state_machine.campaign_status'  # ✅ PAS @workflow.campaign_status
```

### 3. Foundry Proxy avec Workflow

**Symptôme**: Workflow Registry ne reconnaît pas proxies Foundry.

**Solution**:
```php
// ❌ ÉCHOUE
$campaign = CampaignFactory::createOne();
$workflow->apply($campaign, 'publish');

// ✅ CORRECT - Unwrap proxy
$campaignProxy = CampaignFactory::createOne();
$campaign = method_exists($campaignProxy, '_real') ? $campaignProxy->_real() : $campaignProxy;
$workflow->apply($campaign, 'publish');
```

### 4. Timestamps NULL lors PUT

**Symptôme**: Erreur PostgreSQL `null value in column "created_at"` lors PUT.

**Cause**: API Platform denormalizer écrase `createdAt` avec NULL.

**Solution**: Doctrine Event Listener
```php
#[AsDoctrineListener(event: Events::preUpdate)]
class PreserveTimestampsListener {
    public function preUpdate(PreUpdateEventArgs $args): void {
        if ($args->hasChangedField('createdAt')) {
            $newValue = $args->getNewValue('createdAt');
            $oldValue = $args->getOldValue('createdAt');

            if ($newValue === null && $oldValue !== null) {
                $args->setNewValue('createdAt', $oldValue);  // Restore
            }
        }
    }
}
```

### 5. Mercure TLS Error lors Tests

**Symptôme**: Tests échouent avec erreur TLS Mercure.

**Solution**: Désactiver Mercure en environnement test
```yaml
# config/packages/test/api_platform.yaml
api_platform:
    defaults:
        mercure: false
    mercure:
        enabled: false
```

## Configuration & Environment

### Sylius Resource Bundle

```yaml
# config/packages/sylius_resource.yaml
sylius_resource:
    resources:
        app.company:
            driver: doctrine/orm
            classes:
                model: App\Tenant\Domain\Model\Company
                repository: App\Tenant\Infrastructure\Doctrine\Repository\CompanyRepository
                factory: App\Tenant\Infrastructure\Sylius\Factory\CompanyFactory

        app.campaign:
            driver: doctrine/orm
            classes:
                model: App\CampaignManagement\Domain\Model\Campaign
                factory: App\CampaignManagement\Infrastructure\Sylius\Factory\CampaignFactory
```

### API Platform Discovery

```yaml
# config/packages/api_platform.yaml
api_platform:
    mapping:
        paths:
            # Pragmatic DDD: Scan Domain/Model pour #[ApiResource] sur entités
            - '%kernel.project_dir%/src/Tenant/Domain/Model'
            - '%kernel.project_dir%/src/CampaignManagement/Domain/Model'
            - '%kernel.project_dir%/src/Analytics/Domain/Model'
            - '%kernel.project_dir%/src/Settings/Domain/Model'
```

### Variables d'Environnement

```env
# Application
APP_NAME="Campaign Manager"
APP_ENV=production

# Database
DB_CONNECTION=pgsql
DB_HOST=database
DB_DATABASE=ndnm_campaign_manager

# APIs
BITLY_API_KEY=your_bitly_master_key
BREVO_API_KEY=your_brevo_key

# Messenger
MESSENGER_TRANSPORT_DSN=doctrine://default
```

### Migration Status Summary

✅ **DDD Migration - Complete**
- **Branch**: `feature/ddd-sylius` (88 commits)
- **Base**: `4.2` (main branch)
- **Tests**: 683/683 passing (100%)
- **Assertions**: 1,550
- **Breaking Changes**: 0 (100% backward compatible)
- **Documentation**: 14 files (5,300+ lines)
- **Production Ready**: ✅

**Next Step**: Create Pull Request
```bash
cd api/
./create-pr.sh YOUR_GITHUB_USERNAME
```

**PR Details**:
- Title: `feat(ddd): Complete DDD migration with Sylius Resource Bundle`
- Description: `.pr-description.md` (2,500+ words)
- Checklist: `.pr-checklist.md` (all items ✅)

---

**Version**: 1.0 (Optimized from 293KB to 40KB - 86.3% reduction)
**Date**: 2026-01-21
**Status**: Production Ready ✅