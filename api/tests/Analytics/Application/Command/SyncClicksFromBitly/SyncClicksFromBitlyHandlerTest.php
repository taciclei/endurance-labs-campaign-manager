<?php

declare(strict_types=1);

namespace App\Tests\Analytics\Application\Command\SyncClicksFromBitly;

use App\Analytics\Application\Command\SyncClicksFromBitly\SyncClicksFromBitlyCommand;
use App\Analytics\Application\Command\SyncClicksFromBitly\SyncClicksFromBitlyHandler;
use App\Analytics\Domain\Model\Click;
use App\Analytics\Domain\Repository\ClickRepositoryInterface;
use App\Analytics\Infrastructure\Sylius\Factory\ClickFactory;
use App\Bitly\Domain\Model\ValueObject\BitlyLink;
use App\Bitly\Domain\Model\ValueObject\ClickStats;
use App\Bitly\Domain\Port\BitlyGatewayInterface;
use App\CampaignManagement\Domain\Model\Channel;
use App\CampaignManagement\Domain\Repository\ChannelRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class SyncClicksFromBitlyHandlerTest extends TestCase
{
    private BitlyGatewayInterface&MockObject $bitlyGateway;
    private ChannelRepositoryInterface&MockObject $channelRepository;
    private ClickRepositoryInterface&MockObject $clickRepository;
    private ClickFactory $clickFactory;
    private EntityManagerInterface&MockObject $entityManager;
    private EventDispatcherInterface&MockObject $eventDispatcher;
    private LoggerInterface&MockObject $logger;
    private SyncClicksFromBitlyHandler $handler;

    protected function setUp(): void
    {
        $this->bitlyGateway = $this->createMock(BitlyGatewayInterface::class);
        $this->channelRepository = $this->createMock(ChannelRepositoryInterface::class);
        $this->clickRepository = $this->createMock(ClickRepositoryInterface::class);
        $this->clickFactory = new ClickFactory(); // Real factory, not mocked
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->handler = new SyncClicksFromBitlyHandler(
            $this->bitlyGateway,
            $this->channelRepository,
            $this->clickRepository,
            $this->clickFactory,
            $this->entityManager,
            $this->eventDispatcher,
            $this->logger
        );
    }

    public function testSyncClicksForSingleChannelCreatesNewClicks(): void
    {
        // Arrange
        $channel = $this->createConfiguredMock(Channel::class, [
            'getBitlink' => 'bit.ly/test123',
            'getName' => 'LinkedIn',
            'getId' => 1,
        ]);

        $command = SyncClicksFromBitlyCommand::forChannel($channel);

        // Create ClickStats Value Object as return value
        $clickStats = ClickStats::fromApiResponse([
            'total_clicks' => 77,
            'clicks' => [
                ['date' => '2024-01-15', 'count' => 42],
                ['date' => '2024-01-16', 'count' => 35],
            ],
        ]);

        $this->bitlyGateway
            ->expects(self::once())
            ->method('getClickStats')
            ->with(
                self::callback(fn(BitlyLink $bitlink) => $bitlink->toString() === 'bit.ly/test123'),
                self::isInstanceOf(\DateTimeImmutable::class),
                self::isInstanceOf(\DateTimeImmutable::class),
                'day'
            )
            ->willReturn($clickStats);

        // Expect no existing clicks found
        $this->clickRepository
            ->expects(self::exactly(2))
            ->method('findOneBy')
            ->willReturn(null);

        // Expect 2 new clicks to be added
        $this->clickRepository
            ->expects(self::exactly(2))
            ->method('add')
            ->with(self::isInstanceOf(Click::class));

        // Act
        $result = ($this->handler)($command);

        // Assert
        self::assertSame(2, $result['synced']);
        self::assertSame(0, $result['errors']);
    }

    public function testSyncClicksForAllChannels(): void
    {
        // Arrange
        $channel1 = $this->createConfiguredMock(Channel::class, [
            'getBitlink' => 'bit.ly/test1',
            'getName' => 'LinkedIn',
            'getId' => 1,
        ]);

        $channel2 = $this->createConfiguredMock(Channel::class, [
            'getBitlink' => 'bit.ly/test2',
            'getName' => 'Email',
            'getId' => 2,
        ]);

        $command = SyncClicksFromBitlyCommand::forAllChannels();

        $this->channelRepository
            ->expects(self::once())
            ->method('findAllWithBitlinks')
            ->willReturn([$channel1, $channel2]);

        $clickStats = ClickStats::fromApiResponse([
            'total_clicks' => 10,
            'clicks' => [
                ['date' => '2024-01-15', 'count' => 10],
            ],
        ]);

        $this->bitlyGateway
            ->expects(self::exactly(2))
            ->method('getClickStats')
            ->willReturn($clickStats);

        $this->clickRepository
            ->method('findOneBy')
            ->willReturn(null);

        $this->clickRepository
            ->expects(self::exactly(2))
            ->method('add');

        // Act
        $result = ($this->handler)($command);

        // Assert
        self::assertSame(2, $result['synced']);
        self::assertSame(0, $result['errors']);
    }

    public function testSyncUpdatesExistingClick(): void
    {
        // Arrange
        $channel = $this->createConfiguredMock(Channel::class, [
            'getBitlink' => 'bit.ly/test123',
            'getName' => 'LinkedIn',
            'getId' => 1,
        ]);

        $command = SyncClicksFromBitlyCommand::forChannel($channel);

        $clickStats = ClickStats::fromApiResponse([
            'total_clicks' => 100,
            'clicks' => [
                ['date' => '2024-01-15', 'count' => 100],
            ],
        ]);

        $this->bitlyGateway
            ->method('getClickStats')
            ->willReturn($clickStats);

        // Mock existing click
        $existingClick = $this->createMock(Click::class);
        $existingClick
            ->expects(self::once())
            ->method('setCount')
            ->with(100);

        $this->clickRepository
            ->expects(self::once())
            ->method('findOneBy')
            ->willReturn($existingClick);

        // Should NOT add, only update
        $this->clickRepository
            ->expects(self::never())
            ->method('add');

        // Act
        $result = ($this->handler)($command);

        // Assert
        self::assertSame(1, $result['synced']);
        self::assertSame(0, $result['errors']);
    }

    public function testSyncSkipsChannelWithoutBitlink(): void
    {
        // Arrange
        $channelWithoutBitlink = $this->createConfiguredMock(Channel::class, [
            'getBitlink' => null,
            'getId' => 1,
            'getName' => 'No Bitlink Channel',
        ]);

        $command = SyncClicksFromBitlyCommand::forChannel($channelWithoutBitlink);

        // Should NOT call Bitly API
        $this->bitlyGateway
            ->expects(self::never())
            ->method('getClickStats');

        // Should log warning
        $this->logger
            ->expects(self::once())
            ->method('warning')
            ->with(
                'Channel has no bitlink, skipping',
                self::arrayHasKey('channel_id')
            );

        // Act
        $result = ($this->handler)($command);

        // Assert
        self::assertSame(0, $result['synced']);
        self::assertSame(0, $result['errors']);
    }

    public function testSyncHandlesBitlyApiError(): void
    {
        // Arrange
        $channel = $this->createConfiguredMock(Channel::class, [
            'getBitlink' => 'bit.ly/test123',
            'getId' => 1,
            'getName' => 'LinkedIn',
        ]);

        $command = SyncClicksFromBitlyCommand::forChannel($channel);

        // Simulate API error
        $this->bitlyGateway
            ->expects(self::once())
            ->method('getClickStats')
            ->willThrowException(new \RuntimeException('Bitly API error'));

        // Should log error
        $this->logger
            ->expects(self::once())
            ->method('error')
            ->with(
                'Error syncing channel',
                self::callback(fn($context) =>
                    isset($context['channel_id']) &&
                    str_contains($context['error'], 'Bitly API error')
                )
            );

        // Act
        $result = ($this->handler)($command);

        // Assert
        self::assertSame(0, $result['synced']);
        self::assertSame(1, $result['errors']);
    }

    public function testSyncWithDateRange(): void
    {
        // Arrange
        $channel = $this->createConfiguredMock(Channel::class, [
            'getBitlink' => 'bit.ly/test123',
            'getId' => 1,
            'getName' => 'LinkedIn',
        ]);

        $startDate = new \DateTimeImmutable('2024-01-01');
        $endDate = new \DateTimeImmutable('2024-01-31');

        $command = SyncClicksFromBitlyCommand::forChannel($channel, $startDate, $endDate);

        $clickStats = ClickStats::fromApiResponse(['clicks' => []]);

        // Verify correct parameters: BitlyLink VO, startDate, endDate, unit='day'
        $this->bitlyGateway
            ->expects(self::once())
            ->method('getClickStats')
            ->with(
                self::callback(fn(BitlyLink $bitlink) => $bitlink->toString() === 'bit.ly/test123'),
                self::callback(fn(\DateTimeImmutable $date) => $date->format('Y-m-d') === '2024-01-01'),
                self::callback(fn(\DateTimeImmutable $date) => $date->format('Y-m-d') === '2024-01-31'),
                'day'
            )
            ->willReturn($clickStats);

        // Act
        $result = ($this->handler)($command);

        // Assert
        self::assertSame(0, $result['synced']);
        self::assertSame(0, $result['errors']);
    }

    public function testSyncLogsStartAndCompletion(): void
    {
        // Arrange
        $channel = $this->createConfiguredMock(Channel::class, [
            'getBitlink' => 'bit.ly/test123',
            'getId' => 1,
            'getName' => 'LinkedIn',
        ]);

        $command = SyncClicksFromBitlyCommand::forChannel($channel);

        $clickStats = ClickStats::fromApiResponse(['clicks' => []]);

        $this->bitlyGateway
            ->method('getClickStats')
            ->willReturn($clickStats);

        // Expect 3 info logs: start, per-channel, completion
        $this->logger
            ->expects(self::exactly(3))
            ->method('info');

        // Act
        ($this->handler)($command);
    }

    public function testSyncHandlesEmptyBitlyResponse(): void
    {
        // Arrange
        $channel = $this->createConfiguredMock(Channel::class, [
            'getBitlink' => 'bit.ly/test123',
            'getId' => 1,
            'getName' => 'LinkedIn',
        ]);

        $command = SyncClicksFromBitlyCommand::forChannel($channel);

        // Empty response from Bitly
        $clickStats = ClickStats::fromApiResponse(['total_clicks' => 0, 'clicks' => []]);

        $this->bitlyGateway
            ->method('getClickStats')
            ->willReturn($clickStats);

        $this->clickRepository
            ->expects(self::never())
            ->method('add');

        // Act
        $result = ($this->handler)($command);

        // Assert
        self::assertSame(0, $result['synced']);
        self::assertSame(0, $result['errors']);
    }
}
