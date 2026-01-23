<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\ApiPlatform\Processor;

use ApiPlatform\Metadata\IriConverterInterface;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Tenant\Domain\Model\Company;
use App\Tenant\Domain\Model\User;
use App\Tenant\Domain\Model\ValueObject\Email;
use App\Tenant\Domain\Repository\UserRepositoryInterface;
use App\Tenant\Infrastructure\ApiPlatform\Dto\UserDto;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * State Processor that transforms UserDTO to User entity.
 *
 * Handles POST, PUT, PATCH, DELETE operations for User resources.
 */
final readonly class UserStateProcessor implements ProcessorInterface
{
    public function __construct(
        private UserRepositoryInterface $repository,
        private EntityManagerInterface $entityManager,
        private ValidatorInterface $validator,
        private IriConverterInterface $iriConverter
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        assert($data instanceof UserDto);

        // Handle DELETE operation
        if ($operation instanceof Delete) {
            $user = $this->repository->find($uriVariables['id']);
            if ($user) {
                $this->entityManager->remove($user);
                $this->entityManager->flush();
            }

            return null;
        }

        // Handle POST (create new user)
        if (!isset($uriVariables['id'])) {
            return $this->createUser($data);
        }

        // Handle PUT/PATCH (update existing user)
        return $this->updateUser($data, $uriVariables['id']);
    }

    private function createUser(UserDto $dto): UserDto
    {
        // Validate DTO
        $violations = $this->validator->validate($dto);
        if (count($violations) > 0) {
            throw new ValidationFailedException($dto, $violations);
        }

        // Resolve company from IRI or object
        $company = $this->resolveCompany($dto->company);

        // Use factory method for creating users (invitation)
        $user = User::invite(
            Email::fromString($dto->email),
            $dto->firstName,
            $dto->lastName,
            $company,
            $dto->roles
        );

        // Override active status if provided (default is false for invited users)
        if ($dto->active) {
            $user->activate();
        }

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $this->transformToDto($user);
    }

    private function updateUser(UserDto $dto, int $id): UserDto
    {
        $user = $this->repository->find($id);
        if (!$user) {
            throw new \RuntimeException("User with ID {$id} not found");
        }

        // Update properties
        if ($dto->email !== '') {
            $user->setEmail($dto->email);
        }

        if ($dto->firstName !== '') {
            $user->setFirstName($dto->firstName);
        }

        if ($dto->lastName !== '') {
            $user->setLastName($dto->lastName);
        }

        if ($dto->company !== null) {
            $company = $this->resolveCompany($dto->company);
            $user->setCompany($company);
        }

        if (!empty($dto->roles)) {
            $user->setRoles($dto->roles);
        }

        $user->setActive($dto->active);

        // Validate entity
        $violations = $this->validator->validate($user);
        if (count($violations) > 0) {
            throw new ValidationFailedException($user, $violations);
        }

        $this->entityManager->flush();

        return $this->transformToDto($user);
    }

    private function transformToDto(User $user): UserDto
    {
        $dto = new UserDto();
        $dto->id = $user->getId();
        $dto->createdAt = $user->getCreatedAt() instanceof \DateTimeInterface
            ? \DateTimeImmutable::createFromInterface($user->getCreatedAt())
            : null;
        $dto->updatedAt = $user->getUpdatedAt() instanceof \DateTimeInterface
            ? \DateTimeImmutable::createFromInterface($user->getUpdatedAt())
            : null;
        $dto->email = $user->getEmail() ?? '';
        $dto->firstName = $user->getFirstName() ?? '';
        $dto->lastName = $user->getLastName() ?? '';

        // Convert Company object to IRI string
        $company = $user->getCompany();
        $dto->company = $company !== null
            ? $this->iriConverter->getIriFromResource($company)
            : null;

        $dto->roles = $user->getRoles();
        $dto->active = $user->isActive();
        $dto->fullName = $user->getFullName();
        $dto->isSuperAdmin = $user->isSuperAdmin();

        return $dto;
    }

    /**
     * Resolve CompanyInterface from IRI string or object.
     *
     * Handles both cases:
     * - IRI string (e.g., "/admin/companies/1") → fetch Company entity
     * - CompanyInterface object → return as-is
     */
    private function resolveCompany(mixed $company): ?Company
    {
        if ($company === null) {
            return null;
        }

        // If already a Company object, return it
        if ($company instanceof Company) {
            return $company;
        }

        // If it's an IRI string, convert it to Company entity
        if (is_string($company)) {
            $resolvedCompany = $this->iriConverter->getResourceFromIri($company);
            if (!$resolvedCompany instanceof Company) {
                throw new \RuntimeException(sprintf(
                    'Expected Company entity from IRI "%s", got "%s"',
                    $company,
                    get_debug_type($resolvedCompany)
                ));
            }
            return $resolvedCompany;
        }

        throw new \RuntimeException(sprintf(
            'Company must be either an IRI string or a Company object, got "%s"',
            get_debug_type($company)
        ));
    }
}
