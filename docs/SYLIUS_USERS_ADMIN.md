# Adaptation Users & Admin avec Sylius

## Vue d'ensemble

Ce document décrit comment adapter la gestion des utilisateurs et de l'interface admin en utilisant les composants Sylius au lieu de réinventer la roue.

## Composants Sylius Utilisés

### Déjà Installés
- ✅ **sylius/resource-bundle** (1.13.1) : Gestion CRUD des resources
- ✅ **sylius/registry** (1.6.0) : Registry pattern pour services

### À Installer (Recommandé)
- 📦 **sylius/grid-bundle** : Grilles CRUD automatiques pour l'admin
- 📦 **sylius/mailer-bundle** : Emails transactionnels (alternative à Brevo pour certains cas)

### Pas Nécessaires
- ❌ **sylius/admin-bundle** : Trop couplé à l'e-commerce, apporte des dépendances inutiles
- ❌ **sylius/user-bundle** : Utilise un système de Customer/AdminUser complexe, incompatible avec notre OIDC

## Architecture Proposée

### 1. Gestion des Utilisateurs avec Sylius Resource

Au lieu d'avoir un `User` anémique, nous allons utiliser les interfaces Sylius Resource.

#### Interfaces Sylius à Implémenter

```php
use Sylius\Component\Resource\Model\ResourceInterface;
use Sylius\Component\Resource\Model\TimestampableInterface;

interface UserInterface extends ResourceInterface, TimestampableInterface, SymfonyUserInterface
{
    public function getEmail(): ?string;
    public function setEmail(string $email): void;
    public function getFirstName(): ?string;
    public function setFirstName(string $firstName): void;
    public function getLastName(): ?string;
    public function setLastName(string $lastName): void;
    public function getFullName(): string;
    public function getCompany(): ?CompanyInterface;
    public function setCompany(?CompanyInterface $company): void;
    public function getRoles(): array;
    public function setRoles(array $roles): void;
    public function isActive(): bool;
    public function setActive(bool $active): void;
    public function isSuperAdmin(): bool;
}
```

#### Structure DDD + Sylius

```
src/Tenant/
├── Domain/
│   ├── Model/
│   │   ├── UserInterface.php           # Interface métier
│   │   ├── User.php                    # Implémente ResourceInterface
│   │   ├── CompanyInterface.php
│   │   ├── Company.php
│   │   └── ValueObject/
│   │       ├── Email.php
│   │       ├── UserRole.php
│   │       └── CompanyName.php
│   ├── Repository/
│   │   ├── UserRepositoryInterface.php  # Extends RepositoryInterface de Sylius
│   │   └── CompanyRepositoryInterface.php
│   └── Event/
│       ├── UserInvited.php
│       └── CompanyCreated.php
├── Application/
│   ├── Command/
│   │   ├── InviteUser/
│   │   │   ├── InviteUserCommand.php
│   │   │   └── InviteUserHandler.php
│   │   └── CreateCompany/
│   └── Query/
│       └── GetUsersByCompany/
└── Infrastructure/
    ├── Persistence/
    │   └── Doctrine/
    │       ├── UserRepository.php       # Extends EntityRepository implements UserRepositoryInterface
    │       ├── CompanyRepository.php
    │       └── Mapping/
    │           ├── User.orm.xml
    │           └── Company.orm.xml
    ├── Sylius/
    │   ├── Factory/
    │   │   ├── UserFactory.php          # Implements FactoryInterface
    │   │   └── CompanyFactory.php
    │   └── Form/
    │       ├── Type/
    │       │   ├── UserType.php
    │       │   └── CompanyType.php
    │       └── Extension/
    └── Security/
        ├── UserProvider.php              # OIDC integration
        └── Voter/
            └── TenantVoter.php
```

### 2. Configuration Sylius Resource

```yaml
# config/packages/sylius_resource.yaml
sylius_resource:
    resources:
        app.user:
            driver: doctrine/orm
            classes:
                model: App\Tenant\Domain\Model\User
                interface: App\Tenant\Domain\Model\UserInterface
                repository: App\Tenant\Infrastructure\Persistence\Doctrine\UserRepository
                factory: App\Tenant\Infrastructure\Sylius\Factory\UserFactory
                form: App\Tenant\Infrastructure\Sylius\Form\Type\UserType

        app.company:
            driver: doctrine/orm
            classes:
                model: App\Tenant\Domain\Model\Company
                interface: App\Tenant\Domain\Model\CompanyInterface
                repository: App\Tenant\Infrastructure\Persistence\Doctrine\CompanyRepository
                factory: App\Tenant\Infrastructure\Sylius\Factory\CompanyFactory
                form: App\Tenant\Infrastructure\Sylius\Form\Type\CompanyType
```

### 3. Modèle User avec Sylius

```php
// src/Tenant/Domain/Model/User.php
namespace App\Tenant\Domain\Model;

use Sylius\Component\Resource\Model\ResourceInterface;
use Sylius\Component\Resource\Model\TimestampableInterface;
use Sylius\Component\Resource\Model\TimestampableTrait;
use Symfony\Component\Security\Core\User\UserInterface as SymfonyUserInterface;

class User implements UserInterface, ResourceInterface, TimestampableInterface, SymfonyUserInterface
{
    use TimestampableTrait; // Ajoute createdAt/updatedAt automatiquement

    private ?int $id = null;
    private Email $email;
    private string $firstName;
    private string $lastName;
    private ?CompanyInterface $company = null;
    private array $roles = [];
    private bool $active = true;

    public function __construct()
    {
        $this->initializeTimestamps();
        $this->roles = ['ROLE_USER'];
    }

    // Factory method (Domain-Driven Design)
    public static function invite(
        Email $email,
        string $firstName,
        string $lastName,
        CompanyInterface $company,
        array $roles = []
    ): self {
        $user = new self();
        $user->email = $email;
        $user->firstName = $firstName;
        $user->lastName = $lastName;
        $user->company = $company;
        $user->roles = array_merge(['ROLE_USER'], $roles);
        $user->active = false; // Activate on first login

        // Dispatch domain event
        $user->recordEvent(new UserInvited($user->getId(), $email));

        return $user;
    }

    public function activate(): void
    {
        if ($this->active) {
            return;
        }

        $this->active = true;
        $this->recordEvent(new UserActivated($this->getId()));
    }

    public function grantRole(UserRole $role): void
    {
        if (!in_array($role->toString(), $this->roles, true)) {
            $this->roles[] = $role->toString();
        }
    }

    public function revokeRole(UserRole $role): void
    {
        $this->roles = array_filter(
            $this->roles,
            fn(string $r) => $r !== $role->toString()
        );
    }

    // ResourceInterface
    public function getId(): ?int
    {
        return $this->id;
    }

    // UserInterface methods...
    public function getEmail(): ?string
    {
        return $this->email->toString();
    }

    public function getUserIdentifier(): string
    {
        return $this->email->toString();
    }

    public function getRoles(): array
    {
        return array_unique($this->roles);
    }

    public function eraseCredentials(): void
    {
        // OIDC - no password to erase
    }

    public function getFullName(): string
    {
        return trim($this->firstName . ' ' . $this->lastName);
    }

    public function isSuperAdmin(): bool
    {
        return in_array('ROLE_SUPER_ADMIN', $this->getRoles(), true);
    }
}
```

### 4. Factory Sylius

```php
// src/Tenant/Infrastructure/Sylius/Factory/UserFactory.php
namespace App\Tenant\Infrastructure\Sylius\Factory;

use App\Tenant\Domain\Model\User;
use App\Tenant\Domain\Model\UserInterface;
use Sylius\Component\Resource\Factory\FactoryInterface;

final class UserFactory implements FactoryInterface
{
    public function createNew(): UserInterface
    {
        return new User();
    }

    public function createForCompany(CompanyInterface $company): UserInterface
    {
        $user = new User();
        $user->setCompany($company);

        return $user;
    }
}
```

### 5. Repository avec Sylius

```php
// src/Tenant/Infrastructure/Persistence/Doctrine/UserRepository.php
namespace App\Tenant\Infrastructure\Persistence\Doctrine;

use App\Tenant\Domain\Model\User;
use App\Tenant\Domain\Model\UserInterface;
use App\Tenant\Domain\Repository\UserRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class UserRepository extends EntityRepository implements UserRepositoryInterface
{
    public function __construct(
        EntityManagerInterface $entityManager,
        private EventDispatcherInterface $eventDispatcher
    ) {
        parent::__construct($entityManager, $entityManager->getClassMetadata(User::class));
    }

    public function save(UserInterface $user): void
    {
        $this->_em->persist($user);
        $this->_em->flush();

        // Dispatch domain events
        foreach ($user->pullDomainEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }
    }

    public function findByEmail(string $email): ?UserInterface
    {
        return $this->findOneBy(['email.value' => $email]);
    }

    public function findByCompany(CompanyInterface $company): array
    {
        return $this->findBy(['company' => $company]);
    }

    public function findActiveByCompany(CompanyInterface $company): array
    {
        return $this->createQueryBuilder('u')
            ->where('u.company = :company')
            ->andWhere('u.active = :active')
            ->setParameter('company', $company)
            ->setParameter('active', true)
            ->getQuery()
            ->getResult();
    }
}
```

## Intégration avec API Platform

Sylius Resource et API Platform fonctionnent parfaitement ensemble.

```php
// src/Tenant/Infrastructure/ApiPlatform/Resource/UserResource.php
namespace App\Tenant\Infrastructure\ApiPlatform\Resource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Delete;
use App\Tenant\Domain\Model\User;
use App\Tenant\Infrastructure\ApiPlatform\Processor\InviteUserProcessor;

#[ApiResource(
    shortName: 'User',
    operations: [
        new GetCollection(
            uriTemplate: '/admin/users{._format}',
            security: 'is_granted("OIDC_SUPER_ADMIN")',
            paginationClientItemsPerPage: true,
        ),
        new Get(
            uriTemplate: '/admin/users/{id}{._format}',
            security: 'is_granted("OIDC_SUPER_ADMIN")',
        ),
        new Post(
            uriTemplate: '/admin/users{._format}',
            processor: InviteUserProcessor::class,
            security: 'is_granted("OIDC_SUPER_ADMIN")',
        ),
        new Put(
            uriTemplate: '/admin/users/{id}{._format}',
            security: 'is_granted("OIDC_SUPER_ADMIN")',
        ),
        new Delete(
            uriTemplate: '/admin/users/{id}{._format}',
            security: 'is_granted("OIDC_SUPER_ADMIN")',
        ),
    ],
    normalizationContext: [
        'groups' => ['User:read'],
        'skip_null_values' => true,
    ],
    denormalizationContext: [
        'groups' => ['User:write'],
    ],
)]
class UserResource extends User
{
}
```

### Processor qui utilise le Command Handler

```php
// src/Tenant/Infrastructure/ApiPlatform/Processor/InviteUserProcessor.php
namespace App\Tenant\Infrastructure\ApiPlatform\Processor;

use ApiPlatform\State\ProcessorInterface;
use App\Tenant\Application\Command\InviteUser\InviteUserCommand;
use App\Tenant\Application\Command\InviteUser\InviteUserHandler;
use App\Tenant\Domain\Repository\UserRepositoryInterface;

final readonly class InviteUserProcessor implements ProcessorInterface
{
    public function __construct(
        private InviteUserHandler $handler,
        private UserRepositoryInterface $repository
    ) {}

    public function process($data, Operation $operation, array $uriVariables = [], array $context = [])
    {
        $command = new InviteUserCommand(
            email: $data->email,
            firstName: $data->firstName,
            lastName: $data->lastName,
            companyId: $data->company->getId(),
            roles: $data->roles ?? []
        );

        $userId = $this->handler->__invoke($command);

        return $this->repository->findById($userId);
    }
}
```

## Interface Admin avec Sylius Grid Bundle

### Installation

```bash
composer require sylius/grid-bundle
```

### Configuration Grilles

```yaml
# config/packages/sylius_grid.yaml
sylius_grid:
    grids:
        app_admin_user:
            driver:
                name: doctrine/orm
                options:
                    class: App\Tenant\Domain\Model\User
                    repository:
                        method: createQueryBuilder
                        arguments: ['u']
            sorting:
                lastName: asc
            fields:
                id:
                    type: string
                    label: ID
                email:
                    type: string
                    label: Email
                fullName:
                    type: twig
                    label: Nom complet
                    options:
                        template: "@App/Admin/Grid/Field/user_full_name.html.twig"
                company:
                    type: twig
                    label: Entreprise
                    options:
                        template: "@App/Admin/Grid/Field/company.html.twig"
                roles:
                    type: twig
                    label: Rôles
                    options:
                        template: "@App/Admin/Grid/Field/user_roles.html.twig"
                active:
                    type: twig
                    label: Actif
                    options:
                        template: "@App/Admin/Grid/Field/boolean.html.twig"
                createdAt:
                    type: datetime
                    label: Créé le
            filters:
                search:
                    type: string
                    label: Recherche
                    options:
                        fields: [email, firstName, lastName]
                company:
                    type: entity
                    label: Entreprise
                    options:
                        class: App\Tenant\Domain\Model\Company
                active:
                    type: boolean
                    label: Actif uniquement
            actions:
                main:
                    create:
                        type: create
                        label: Inviter un utilisateur
                item:
                    update:
                        type: update
                    delete:
                        type: delete
```

### Controller Admin

```php
// src/Tenant/Infrastructure/Web/Controller/Admin/UserController.php
namespace App\Tenant\Infrastructure\Web\Controller\Admin;

use Sylius\Bundle\ResourceBundle\Controller\ResourceController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class UserController extends ResourceController
{
    // Sylius gère automatiquement CRUD via configuration

    public function inviteAction(Request $request): Response
    {
        // Logique custom d'invitation
        // Envoi email via Brevo

        return $this->redirectToRoute('app_admin_user_index');
    }
}
```

## Avantages de cette Approche

### 1. **Sylius Resource Bundle**
- ✅ Factories standardisées
- ✅ Repositories avec méthodes communes
- ✅ Configuration YAML centralisée
- ✅ Compatible DDD (interfaces dans Domain)

### 2. **Sylius Grid Bundle** (optionnel)
- ✅ Grilles CRUD auto-générées
- ✅ Filtres et tri automatiques
- ✅ Pagination intégrée
- ✅ Templates Twig customisables
- ✅ Export CSV/Excel possible

### 3. **Compatibilité DDD**
- ✅ Domain reste pur (pas de dépendance Sylius dans Model)
- ✅ Infrastructure utilise Sylius (Repository, Factory)
- ✅ CQRS préservé (Command/Query handlers)
- ✅ Domain Events fonctionnent

### 4. **API Platform Inchangée**
- ✅ Endpoints REST identiques
- ✅ Processors personnalisés
- ✅ Sérialisation groups
- ✅ Security expressions

## Comparaison des Options

### Option 1 : Sylius Resource Only (Actuel)
```yaml
Packages: sylius/resource-bundle
Interface Admin: API Platform + React Admin (PWA)
CRUD Backend: State Processors + Repository
Complexité: Moyenne
DDD Compatible: ✅
```

### Option 2 : + Sylius Grid Bundle (Recommandé)
```yaml
Packages: + sylius/grid-bundle
Interface Admin: Grilles Sylius (Twig) OU React Admin
CRUD Backend: ResourceController + Grid Config
Complexité: Faible (config YAML)
DDD Compatible: ✅
Avantages: Génération auto UI admin, filtres, tri
```

### Option 3 : Full Sylius Stack (Non Recommandé)
```yaml
Packages: + sylius/admin-bundle, sylius/ui-bundle, etc.
Interface Admin: Sylius Admin complet
CRUD Backend: Sylius complet
Complexité: Élevée
DDD Compatible: ⚠️ (beaucoup de couplage)
Problèmes: Dépendances e-commerce, OIDC incompatible
```

## Migration Plan

### Phase 1 : Migrer User vers Sylius Resource (2-3h)
1. ✅ Créer `UserInterface` dans Domain
2. ✅ Adapter `User` pour implémenter `ResourceInterface`
3. ✅ Créer `UserFactory` Sylius
4. ✅ Adapter `UserRepository` pour extends `EntityRepository` Sylius
5. ✅ Configurer dans `sylius_resource.yaml`
6. ✅ Tester endpoints API Platform

### Phase 2 : Migrer Company vers Sylius Resource (1-2h)
1. ✅ Même processus que User
2. ✅ Configurer relations User ↔ Company

### Phase 3 : Installer Sylius Grid Bundle (Optionnel) (3-4h)
1. 📦 `composer require sylius/grid-bundle`
2. ✅ Configurer grille Users
3. ✅ Configurer grille Companies
4. ✅ Créer templates Twig custom
5. ✅ Tester interface admin

### Phase 4 : Value Objects + Domain Logic (2-3h)
1. ✅ Créer `Email` Value Object
2. ✅ Créer `UserRole` Value Object
3. ✅ Ajouter méthodes métier (activate, grantRole, etc.)
4. ✅ Tests unitaires

## Fichiers à Créer/Modifier

### À Créer
```
src/Tenant/Domain/Model/UserInterface.php
src/Tenant/Domain/Model/User.php (nouveau DDD)
src/Tenant/Domain/Model/CompanyInterface.php
src/Tenant/Domain/Model/Company.php (nouveau DDD)
src/Tenant/Domain/Model/ValueObject/Email.php
src/Tenant/Domain/Model/ValueObject/UserRole.php
src/Tenant/Domain/Repository/UserRepositoryInterface.php
src/Tenant/Domain/Repository/CompanyRepositoryInterface.php
src/Tenant/Infrastructure/Sylius/Factory/UserFactory.php
src/Tenant/Infrastructure/Sylius/Factory/CompanyFactory.php
src/Tenant/Infrastructure/Persistence/Doctrine/UserRepository.php (nouveau)
src/Tenant/Infrastructure/Persistence/Doctrine/CompanyRepository.php (nouveau)
config/packages/sylius_resource.yaml
```

### À Migrer/Adapter
```
src/Entity/User.php → src/Tenant/Domain/Model/User.php
src/Entity/Company.php → src/Tenant/Domain/Model/Company.php
src/Repository/UserRepository.php → src/Tenant/Infrastructure/Persistence/Doctrine/UserRepository.php
src/Repository/CompanyRepository.php → src/Tenant/Infrastructure/Persistence/Doctrine/CompanyRepository.php
```

## Exemples d'Utilisation

### Service Layer

```php
// Dans un Command Handler
use Sylius\Component\Resource\Factory\FactoryInterface;
use Sylius\Component\Resource\Repository\RepositoryInterface;

final readonly class InviteUserHandler
{
    public function __construct(
        private FactoryInterface $userFactory,        // UserFactory via DI
        private RepositoryInterface $userRepository,  // UserRepository via DI
        private BrevoService $mailer
    ) {}

    public function __invoke(InviteUserCommand $command): int
    {
        // Factory Sylius
        $user = $this->userFactory->createNew();
        $user->setEmail($command->email);
        $user->setFirstName($command->firstName);
        // ...

        // Repository Sylius
        $this->userRepository->add($user);

        // Business logic
        $this->mailer->sendInvitation($user);

        return $user->getId();
    }
}
```

### Service Configuration

```yaml
# config/services.yaml
services:
    # Factories Sylius auto-configurés
    App\Tenant\Infrastructure\Sylius\Factory\UserFactory:
        tags: ['sylius.factory']

    # Repositories Sylius auto-configurés
    App\Tenant\Infrastructure\Persistence\Doctrine\UserRepository:
        arguments:
            $entityManager: '@doctrine.orm.entity_manager'
        tags: ['sylius.repository']
```

## Conclusion

Cette approche permet de :

1. ✅ **Utiliser Sylius Resource Bundle** pour la gestion standardisée des resources
2. ✅ **Garder la compatibilité DDD** (Domain pur, Infrastructure dépend de Sylius)
3. ✅ **Conserver API Platform** pour l'API REST
4. ✅ **Optionnellement ajouter Sylius Grid** pour une UI admin auto-générée
5. ✅ **Éviter le bloat** de Sylius complet (e-commerce non nécessaire)

Le meilleur des deux mondes : la puissance de Sylius Resource sans le couplage fort de Sylius complet.
