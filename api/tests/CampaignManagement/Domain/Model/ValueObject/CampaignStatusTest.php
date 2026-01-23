<?php

declare(strict_types=1);

namespace App\Tests\CampaignManagement\Domain\Model\ValueObject;

use App\CampaignManagement\Domain\Model\ValueObject\CampaignStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests for CampaignStatus Value Object.
 */
final class CampaignStatusTest extends TestCase
{
    public function testDraftFactory(): void
    {
        $status = CampaignStatus::draft();

        $this->assertInstanceOf(CampaignStatus::class, $status);
        $this->assertEquals('draft', $status->getValue());
        $this->assertTrue($status->isDraft());
        $this->assertFalse($status->isActive());
        $this->assertEquals('Draft', $status->getLabel());
        $this->assertEquals('gray', $status->getColor());
    }

    public function testActiveFactory(): void
    {
        $status = CampaignStatus::active();

        $this->assertEquals('active', $status->getValue());
        $this->assertTrue($status->isActive());
        $this->assertFalse($status->isPaused());
        $this->assertEquals('Active', $status->getLabel());
        $this->assertEquals('green', $status->getColor());
    }

    public function testPausedFactory(): void
    {
        $status = CampaignStatus::paused();

        $this->assertEquals('paused', $status->getValue());
        $this->assertTrue($status->isPaused());
        $this->assertFalse($status->isCompleted());
        $this->assertEquals('Paused', $status->getLabel());
        $this->assertEquals('yellow', $status->getColor());
    }

    public function testCompletedFactory(): void
    {
        $status = CampaignStatus::completed();

        $this->assertEquals('completed', $status->getValue());
        $this->assertTrue($status->isCompleted());
        $this->assertFalse($status->isArchived());
        $this->assertEquals('Completed', $status->getLabel());
        $this->assertEquals('blue', $status->getColor());
    }

    public function testArchivedFactory(): void
    {
        $status = CampaignStatus::archived();

        $this->assertEquals('archived', $status->getValue());
        $this->assertTrue($status->isArchived());
        $this->assertFalse($status->isDraft());
        $this->assertEquals('Archived', $status->getLabel());
        $this->assertEquals('zinc', $status->getColor());
    }

    public function testFromStringValidValue(): void
    {
        $status = CampaignStatus::fromString('active');

        $this->assertEquals('active', $status->getValue());
        $this->assertTrue($status->isActive());
    }

    public function testFromStringThrowsExceptionForInvalidValue(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid campaign status "invalid". Valid statuses are: draft, active, paused, completed, archived');

        CampaignStatus::fromString('invalid');
    }

    public function testEqualsReturnsTrueForSameStatus(): void
    {
        $status1 = CampaignStatus::active();
        $status2 = CampaignStatus::active();

        $this->assertTrue($status1->equals($status2));
    }

    public function testEqualsReturnsFalseForDifferentStatuses(): void
    {
        $status1 = CampaignStatus::active();
        $status2 = CampaignStatus::paused();

        $this->assertFalse($status1->equals($status2));
    }

    public function testToString(): void
    {
        $status = CampaignStatus::completed();

        $this->assertEquals('completed', (string) $status);
        $this->assertEquals('completed', $status->__toString());
    }

    public function testGetValidStatuses(): void
    {
        $validStatuses = CampaignStatus::getValidStatuses();

        $this->assertIsArray($validStatuses);
        $this->assertCount(5, $validStatuses);
        $this->assertContains('draft', $validStatuses);
        $this->assertContains('active', $validStatuses);
        $this->assertContains('paused', $validStatuses);
        $this->assertContains('completed', $validStatuses);
        $this->assertContains('archived', $validStatuses);
    }

    public function testAllStatusCheckersReturnFalseForOtherStatuses(): void
    {
        $status = CampaignStatus::paused();

        $this->assertTrue($status->isPaused());
        $this->assertFalse($status->isDraft());
        $this->assertFalse($status->isActive());
        $this->assertFalse($status->isCompleted());
        $this->assertFalse($status->isArchived());
    }

    public function testLabelsAreCorrect(): void
    {
        $this->assertEquals('Draft', CampaignStatus::draft()->getLabel());
        $this->assertEquals('Active', CampaignStatus::active()->getLabel());
        $this->assertEquals('Paused', CampaignStatus::paused()->getLabel());
        $this->assertEquals('Completed', CampaignStatus::completed()->getLabel());
        $this->assertEquals('Archived', CampaignStatus::archived()->getLabel());
    }

    public function testColorsAreCorrect(): void
    {
        $this->assertEquals('gray', CampaignStatus::draft()->getColor());
        $this->assertEquals('green', CampaignStatus::active()->getColor());
        $this->assertEquals('yellow', CampaignStatus::paused()->getColor());
        $this->assertEquals('blue', CampaignStatus::completed()->getColor());
        $this->assertEquals('zinc', CampaignStatus::archived()->getColor());
    }

    public function testValueObjectIsImmutable(): void
    {
        $status = CampaignStatus::active();

        // Value objects should be readonly, no setters available
        $this->assertEquals('active', $status->getValue());

        // Creating a new instance doesn't affect the original
        $newStatus = CampaignStatus::fromString('paused');
        $this->assertEquals('active', $status->getValue());
        $this->assertEquals('paused', $newStatus->getValue());
    }

    #[DataProvider('provideAllValidStatuses')]
    public function testFromStringAcceptsAllValidStatuses(string $statusValue): void
    {
        $status = CampaignStatus::fromString($statusValue);

        $this->assertEquals($statusValue, $status->getValue());
    }

    public static function provideAllValidStatuses(): array
    {
        return [
            'draft' => ['draft'],
            'active' => ['active'],
            'paused' => ['paused'],
            'completed' => ['completed'],
            'archived' => ['archived'],
        ];
    }

    // Business logic methods tests

    public function testIsRunningReturnsTrueForActiveAndPaused(): void
    {
        $this->assertTrue(CampaignStatus::active()->isRunning());
        $this->assertTrue(CampaignStatus::paused()->isRunning());
        $this->assertFalse(CampaignStatus::draft()->isRunning());
        $this->assertFalse(CampaignStatus::completed()->isRunning());
        $this->assertFalse(CampaignStatus::archived()->isRunning());
    }

    public function testHasEndedReturnsTrueForCompletedAndArchived(): void
    {
        $this->assertTrue(CampaignStatus::completed()->hasEnded());
        $this->assertTrue(CampaignStatus::archived()->hasEnded());
        $this->assertFalse(CampaignStatus::draft()->hasEnded());
        $this->assertFalse(CampaignStatus::active()->hasEnded());
        $this->assertFalse(CampaignStatus::paused()->hasEnded());
    }

    public function testCanBeModifiedReturnsTrueOnlyForDraft(): void
    {
        $this->assertTrue(CampaignStatus::draft()->canBeModified());
        $this->assertFalse(CampaignStatus::active()->canBeModified());
        $this->assertFalse(CampaignStatus::paused()->canBeModified());
        $this->assertFalse(CampaignStatus::completed()->canBeModified());
        $this->assertFalse(CampaignStatus::archived()->canBeModified());
    }
}
