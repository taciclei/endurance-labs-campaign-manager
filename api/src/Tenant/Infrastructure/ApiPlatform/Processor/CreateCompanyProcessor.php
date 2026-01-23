<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\ApiPlatform\Processor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Tenant\Domain\Model\Company;
use App\Tenant\Domain\Repository\CompanyRepositoryInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * API Platform Processor for creating companies.
 *
 * Manually creates Company entity from JSON request to work around
 * denormalization issues with separate Resource class pattern.
 */
final readonly class CreateCompanyProcessor implements ProcessorInterface
{
    public function __construct(
        private CompanyRepositoryInterface $companyRepository,
        private ValidatorInterface $validator
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        // Get the request from context
        $request = $context['request'] ?? throw new \RuntimeException('No request in context');
        if (!$request instanceof \Symfony\Component\HttpFoundation\Request) {
            throw new \RuntimeException('Invalid request object');
        }

        // Parse the JSON body
        $requestData = json_decode($request->getContent(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException('Invalid JSON: ' . json_last_error_msg());
        }

        // Create a new Company entity
        $company = new Company();

        // Set properties based on denormalization groups (Company:write)
        if (isset($requestData['name'])) {
            $company->setName($requestData['name']);
        }
        if (isset($requestData['email'])) {
            $company->setEmail($requestData['email']);
        }
        if (isset($requestData['phone'])) {
            $company->setPhone($requestData['phone']);
        }
        if (isset($requestData['address'])) {
            $company->setAddress($requestData['address']);
        }
        if (isset($requestData['city'])) {
            $company->setCity($requestData['city']);
        }
        if (isset($requestData['postalCode'])) {
            $company->setPostalCode($requestData['postalCode']);
        }
        if (isset($requestData['country'])) {
            $company->setCountry($requestData['country']);
        }
        if (isset($requestData['active'])) {
            $company->setActive($requestData['active']);
        }

        // Validate the company entity
        $violations = $this->validator->validate($company);
        if (count($violations) > 0) {
            throw new \Symfony\Component\Validator\Exception\ValidationFailedException($company, $violations);
        }

        // Persist the new company
        $this->companyRepository->add($company);

        return $company;
    }
}
