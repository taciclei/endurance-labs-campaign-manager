<?php

declare(strict_types=1);

namespace App\Tests\Doctrine\Orm\Extension;

use App\Doctrine\Orm\Extension\ClickTenantExtension;
use App\CampaignManagement\Domain\Model\Campaign;
use App\Analytics\Domain\Model\Click;
use App\Tenant\Domain\Model\Company;
use App\Tenant\Domain\Model\User;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;

final class ClickTenantExtensionTest extends TestCase
{
    public function testDoesNotFilterWhenNotClick(): void
    {
        $security = $this->createMock(Security::class);
        $security->expects($this->never())->method('getUser');

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects($this->never())->method('andWhere');

        $extension = new ClickTenantExtension($security);
        $extension->applyToCollection(
            $queryBuilder,
            $this->createMock(\ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface::class),
            Campaign::class, // Not Click
        );
    }

    public function testDoesNotFilterWhenNoUserAuthenticated(): void
    {
        $security = $this->createMock(Security::class);
        $security->expects($this->any())
            ->method('getUser')
            ->willReturn(null);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects($this->any())
            ->method('getRootAliases')
            ->willReturn(['cl']);
        $queryBuilder->expects($this->never())->method('andWhere');

        $extension = new ClickTenantExtension($security);
        $extension->applyToCollection(
            $queryBuilder,
            $this->createMock(\ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface::class),
            Click::class,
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
        $queryBuilder->expects($this->any())
            ->method('getRootAliases')
            ->willReturn(['cl']);
        $queryBuilder->expects($this->never())->method('andWhere');

        $extension = new ClickTenantExtension($security);
        $extension->applyToCollection(
            $queryBuilder,
            $this->createMock(\ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface::class),
            Click::class,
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
            ->willReturn(['cl']);
        $queryBuilder->expects($this->any())
            ->method('andWhere')
            ->with('1 = 0') // No results
            ->willReturnSelf();

        $extension = new ClickTenantExtension($security);
        $extension->applyToCollection(
            $queryBuilder,
            $this->createMock(\ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface::class),
            Click::class,
        );
    }

    public function testFiltersClicksByCompanyViaChannelAndCampaign(): void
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
            ->willReturn(['cl']);

        // Expect two innerJoin calls
        $queryBuilder->expects($this->exactly(2))
            ->method('innerJoin')
            ->willReturnCallback(function ($join, $alias) use ($queryBuilder) {
                static $callCount = 0;
                ++$callCount;

                if ($callCount === 1) {
                    $this->assertSame('cl.channel', $join);
                    $this->assertSame('channel', $alias);
                } elseif ($callCount === 2) {
                    $this->assertSame('channel.campaign', $join);
                    $this->assertSame('campaign', $alias);
                }

                return $queryBuilder;
            });

        $queryBuilder->expects($this->any())
            ->method('andWhere')
            ->with('campaign.company = :userCompany')
            ->willReturnSelf();

        $queryBuilder->expects($this->any())
            ->method('setParameter')
            ->with('userCompany', $company)
            ->willReturnSelf();

        $extension = new ClickTenantExtension($security);
        $extension->applyToCollection(
            $queryBuilder,
            $this->createMock(\ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface::class),
            Click::class,
        );
    }

    public function testAppliesFilteringToItemQuery(): void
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
            ->willReturn(['cl']);

        $queryBuilder->expects($this->exactly(2))
            ->method('innerJoin')
            ->willReturnSelf();

        $queryBuilder->expects($this->any())
            ->method('andWhere')
            ->with('campaign.company = :userCompany')
            ->willReturnSelf();

        $queryBuilder->expects($this->any())
            ->method('setParameter')
            ->with('userCompany', $company)
            ->willReturnSelf();

        $extension = new ClickTenantExtension($security);
        $extension->applyToItem(
            $queryBuilder,
            $this->createMock(\ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface::class),
            Click::class,
            ['id' => 1],
        );
    }
}
