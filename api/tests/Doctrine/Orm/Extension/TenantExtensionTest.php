<?php

declare(strict_types=1);

namespace App\Tests\Doctrine\Orm\Extension;

use App\Doctrine\Orm\Extension\TenantExtension;
use App\CampaignManagement\Domain\Model\Campaign;
use App\CampaignManagement\Domain\Model\Channel;
use App\Tenant\Domain\Model\Company;
use App\Tenant\Domain\Model\User;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;

final class TenantExtensionTest extends TestCase
{
    public function testDoesNotFilterWhenNotCampaignOrChannel(): void
    {
        $security = $this->createMock(Security::class);
        $security->expects($this->never())->method('getUser');

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects($this->never())->method('andWhere');

        $extension = new TenantExtension($security);
        $extension->applyToCollection(
            $queryBuilder,
            $this->createMock(\ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface::class),
            User::class, // Not Campaign or Channel
        );
    }

    public function testDoesNotFilterWhenNoUserAuthenticated(): void
    {
        $security = $this->createMock(Security::class);
        $security->expects($this->any())
            ->method('getUser')
            ->willReturn(null);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        // When no user, the extension returns early without calling getRootAliases
        $queryBuilder->expects($this->never())->method('getRootAliases');
        $queryBuilder->expects($this->never())->method('andWhere');

        $extension = new TenantExtension($security);
        $extension->applyToCollection(
            $queryBuilder,
            $this->createMock(\ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface::class),
            Campaign::class,
        );
    }

    public function testDoesNotFilterWhenSuperAdmin(): void
    {
        $user = $this->createMock(User::class);

        $security = $this->createMock(Security::class);
        $security->expects($this->any())
            ->method('getUser')
            ->willReturn($user);
        $security->expects($this->any())
            ->method('isGranted')
            ->with('OIDC_SUPER_ADMIN')
            ->willReturn(true);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        // When super admin, the extension returns early without calling getRootAliases
        $queryBuilder->expects($this->never())->method('getRootAliases');
        $queryBuilder->expects($this->never())->method('andWhere');

        $extension = new TenantExtension($security);
        $extension->applyToCollection(
            $queryBuilder,
            $this->createMock(\ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface::class),
            Campaign::class,
        );
    }

    public function testFiltersWhenUserWithoutCompany(): void
    {
        $user = $this->createMock(User::class);
        $user->expects($this->any())
            ->method('getCompany')
            ->willReturn(null);

        $security = $this->createMock(Security::class);
        $security->expects($this->any())
            ->method('getUser')
            ->willReturn($user);
        $security->expects($this->any())
            ->method('isGranted')
            ->with('OIDC_SUPER_ADMIN')
            ->willReturn(false);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects($this->any())
            ->method('getRootAliases')
            ->willReturn(['c']);
        $queryBuilder->expects($this->any())
            ->method('andWhere')
            ->with('1 = 0') // No results
            ->willReturnSelf();

        $extension = new TenantExtension($security);
        $extension->applyToCollection(
            $queryBuilder,
            $this->createMock(\ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface::class),
            Campaign::class,
        );
    }

    public function testFiltersCampaignsByCompany(): void
    {
        $company = $this->createMock(Company::class);

        $user = $this->createMock(User::class);
        $user->expects($this->any())
            ->method('getCompany')
            ->willReturn($company);

        $security = $this->createMock(Security::class);
        $security->expects($this->any())
            ->method('getUser')
            ->willReturn($user);
        $security->expects($this->any())
            ->method('isGranted')
            ->with('OIDC_SUPER_ADMIN')
            ->willReturn(false);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects($this->any())
            ->method('getRootAliases')
            ->willReturn(['c']);
        $queryBuilder->expects($this->any())
            ->method('andWhere')
            ->with('c.company = :userCompany')
            ->willReturnSelf();
        $queryBuilder->expects($this->any())
            ->method('setParameter')
            ->with('userCompany', $company)
            ->willReturnSelf();

        $extension = new TenantExtension($security);
        $extension->applyToCollection(
            $queryBuilder,
            $this->createMock(\ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface::class),
            Campaign::class,
        );
    }

    public function testFiltersChannelsByCompanyViaCampaign(): void
    {
        $company = $this->createMock(Company::class);

        $user = $this->createMock(User::class);
        $user->expects($this->any())
            ->method('getCompany')
            ->willReturn($company);

        $security = $this->createMock(Security::class);
        $security->expects($this->any())
            ->method('getUser')
            ->willReturn($user);
        $security->expects($this->any())
            ->method('isGranted')
            ->with('OIDC_SUPER_ADMIN')
            ->willReturn(false);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects($this->any())
            ->method('getRootAliases')
            ->willReturn(['ch']);
        $queryBuilder->expects($this->any())
            ->method('innerJoin')
            ->with('ch.campaign', 'campaign')
            ->willReturnSelf();
        $queryBuilder->expects($this->any())
            ->method('andWhere')
            ->with('campaign.company = :userCompany')
            ->willReturnSelf();
        $queryBuilder->expects($this->any())
            ->method('setParameter')
            ->with('userCompany', $company)
            ->willReturnSelf();

        $extension = new TenantExtension($security);
        $extension->applyToCollection(
            $queryBuilder,
            $this->createMock(\ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface::class),
            Channel::class,
        );
    }
}
