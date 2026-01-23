<?php

declare(strict_types=1);

namespace App\Tests\CampaignManagement\Domain\Model\ValueObject;

use App\CampaignManagement\Domain\Model\ValueObject\DateRange;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DateRangeTest extends TestCase
{
    public function testCreateWithValidDates(): void
    {
        $startDate = new \DateTimeImmutable('2024-01-01');
        $endDate = new \DateTimeImmutable('2024-12-31');

        $dateRange = DateRange::create($startDate, $endDate);

        self::assertSame($startDate, $dateRange->getStartDate());
        self::assertSame($endDate, $dateRange->getEndDate());
    }

    public function testCreateThrowsExceptionWhenEndDateBeforeStartDate(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('End date (2024-01-01) cannot be before start date (2024-12-31)');

        DateRange::create(
            new \DateTimeImmutable('2024-12-31'),
            new \DateTimeImmutable('2024-01-01')
        );
    }

    public function testCreateWithSameDateIsValid(): void
    {
        $date = new \DateTimeImmutable('2024-06-15');

        $dateRange = DateRange::create($date, $date);

        self::assertEquals($date, $dateRange->getStartDate());
        self::assertEquals($date, $dateRange->getEndDate());
    }

    public function testCreateWithNullDatesIsValid(): void
    {
        $dateRange = DateRange::create(null, null);

        self::assertNull($dateRange->getStartDate());
        self::assertNull($dateRange->getEndDate());
    }

    public function testFromStrings(): void
    {
        $dateRange = DateRange::fromStrings('2024-01-01', '2024-12-31');

        self::assertEquals(new \DateTimeImmutable('2024-01-01'), $dateRange->getStartDate());
        self::assertEquals(new \DateTimeImmutable('2024-12-31'), $dateRange->getEndDate());
    }

    public function testFromStringsWithNullValues(): void
    {
        $dateRange = DateRange::fromStrings(null, null);

        self::assertNull($dateRange->getStartDate());
        self::assertNull($dateRange->getEndDate());
    }

    public function testFromStringsThrowsExceptionForInvalidDate(): void
    {
        $this->expectException(\Exception::class);

        DateRange::fromStrings('invalid-date', '2024-12-31');
    }

    public function testEmpty(): void
    {
        $dateRange = DateRange::empty();

        self::assertNull($dateRange->getStartDate());
        self::assertNull($dateRange->getEndDate());
        self::assertTrue($dateRange->isEmpty());
    }

    public function testFromStartAndDuration(): void
    {
        $startDate = new \DateTimeImmutable('2024-01-01');
        $duration = new \DateInterval('P30D'); // 30 days

        $dateRange = DateRange::fromStartAndDuration($startDate, $duration);

        self::assertEquals($startDate, $dateRange->getStartDate());
        self::assertEquals(new \DateTimeImmutable('2024-01-31'), $dateRange->getEndDate());
    }

    public function testFromStartAndDays(): void
    {
        $startDate = new \DateTimeImmutable('2024-01-01');

        $dateRange = DateRange::fromStartAndDays($startDate, 30);

        self::assertEquals($startDate, $dateRange->getStartDate());
        self::assertEquals(new \DateTimeImmutable('2024-01-31'), $dateRange->getEndDate());
    }

    public function testFromStartAndDaysThrowsExceptionForNegativeDays(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Number of days must be >= 0');

        DateRange::fromStartAndDays(new \DateTimeImmutable('2024-01-01'), -5);
    }

    public function testIsEmpty(): void
    {
        $emptyRange = DateRange::create(null, null);
        $nonEmptyRange = DateRange::create(
            new \DateTimeImmutable('2024-01-01'),
            new \DateTimeImmutable('2024-12-31')
        );
        $partialRange = DateRange::create(new \DateTimeImmutable('2024-01-01'), null);

        self::assertTrue($emptyRange->isEmpty());
        self::assertFalse($nonEmptyRange->isEmpty());
        self::assertFalse($partialRange->isEmpty());
    }

    public function testIsComplete(): void
    {
        $completeRange = DateRange::create(
            new \DateTimeImmutable('2024-01-01'),
            new \DateTimeImmutable('2024-12-31')
        );
        $emptyRange = DateRange::create(null, null);
        $partialRange = DateRange::create(new \DateTimeImmutable('2024-01-01'), null);

        self::assertTrue($completeRange->isComplete());
        self::assertFalse($emptyRange->isComplete());
        self::assertFalse($partialRange->isComplete());
    }

    public function testIsOpenEnded(): void
    {
        $openEndedRange = DateRange::create(new \DateTimeImmutable('2024-01-01'), null);
        $completeRange = DateRange::create(
            new \DateTimeImmutable('2024-01-01'),
            new \DateTimeImmutable('2024-12-31')
        );
        $emptyRange = DateRange::create(null, null);

        self::assertTrue($openEndedRange->isOpenEnded());
        self::assertFalse($completeRange->isOpenEnded());
        self::assertFalse($emptyRange->isOpenEnded());
    }

    public function testGetDurationInDays(): void
    {
        $dateRange = DateRange::create(
            new \DateTimeImmutable('2024-01-01'),
            new \DateTimeImmutable('2024-01-31')
        );

        self::assertSame(30, $dateRange->getDurationInDays());
    }

    public function testGetDurationInDaysReturnsNullForIncompleteRange(): void
    {
        $partialRange = DateRange::create(new \DateTimeImmutable('2024-01-01'), null);

        self::assertNull($partialRange->getDurationInDays());
    }

    #[DataProvider('containsDateProvider')]
    public function testContains(\DateTimeImmutable $date, bool $expected): void
    {
        $dateRange = DateRange::create(
            new \DateTimeImmutable('2024-01-01'),
            new \DateTimeImmutable('2024-12-31')
        );

        self::assertSame($expected, $dateRange->contains($date));
    }

    public static function containsDateProvider(): array
    {
        return [
            'date before range' => [new \DateTimeImmutable('2023-12-31'), false],
            'start date' => [new \DateTimeImmutable('2024-01-01'), true],
            'date within range' => [new \DateTimeImmutable('2024-06-15'), true],
            'end date' => [new \DateTimeImmutable('2024-12-31'), true],
            'date after range' => [new \DateTimeImmutable('2025-01-01'), false],
        ];
    }

    public function testContainsReturnsFalseForIncompleteRange(): void
    {
        $partialRange = DateRange::create(new \DateTimeImmutable('2024-01-01'), null);

        self::assertFalse($partialRange->contains(new \DateTimeImmutable('2024-06-15')));
    }

    public function testOverlaps(): void
    {
        $range1 = DateRange::create(
            new \DateTimeImmutable('2024-01-01'),
            new \DateTimeImmutable('2024-06-30')
        );
        $range2 = DateRange::create(
            new \DateTimeImmutable('2024-06-01'),
            new \DateTimeImmutable('2024-12-31')
        );
        $range3 = DateRange::create(
            new \DateTimeImmutable('2024-07-01'),
            new \DateTimeImmutable('2024-12-31')
        );

        self::assertTrue($range1->overlaps($range2));
        self::assertFalse($range1->overlaps($range3));
    }

    public function testOverlapsReturnsFalseForIncompleteRanges(): void
    {
        $completeRange = DateRange::create(
            new \DateTimeImmutable('2024-01-01'),
            new \DateTimeImmutable('2024-12-31')
        );
        $partialRange = DateRange::create(new \DateTimeImmutable('2024-01-01'), null);

        self::assertFalse($completeRange->overlaps($partialRange));
        self::assertFalse($partialRange->overlaps($completeRange));
    }

    public function testEquals(): void
    {
        $range1 = DateRange::create(
            new \DateTimeImmutable('2024-01-01'),
            new \DateTimeImmutable('2024-12-31')
        );
        $range2 = DateRange::create(
            new \DateTimeImmutable('2024-01-01'),
            new \DateTimeImmutable('2024-12-31')
        );
        $range3 = DateRange::create(
            new \DateTimeImmutable('2024-01-01'),
            new \DateTimeImmutable('2024-06-30')
        );

        self::assertTrue($range1->equals($range2));
        self::assertFalse($range1->equals($range3));
    }

    public function testEqualsWithNullDates(): void
    {
        $emptyRange1 = DateRange::create(null, null);
        $emptyRange2 = DateRange::create(null, null);

        self::assertTrue($emptyRange1->equals($emptyRange2));
    }

    #[DataProvider('formatProvider')]
    public function testFormat(DateRange $dateRange, string $expected): void
    {
        self::assertSame($expected, $dateRange->format('Y-m-d'));
    }

    public static function formatProvider(): array
    {
        return [
            'empty range' => [
                DateRange::create(null, null),
                'No date range'
            ],
            'open-ended range' => [
                DateRange::create(new \DateTimeImmutable('2024-01-01'), null),
                'From 2024-01-01 (open-ended)'
            ],
            'complete range' => [
                DateRange::create(
                    new \DateTimeImmutable('2024-01-01'),
                    new \DateTimeImmutable('2024-12-31')
                ),
                '2024-01-01 to 2024-12-31'
            ],
            'until date only' => [
                DateRange::create(null, new \DateTimeImmutable('2024-12-31')),
                'Until 2024-12-31'
            ],
        ];
    }

    public function testToArray(): void
    {
        $dateRange = DateRange::create(
            new \DateTimeImmutable('2024-01-01'),
            new \DateTimeImmutable('2024-12-31')
        );

        $array = $dateRange->toArray();

        self::assertSame([
            'startDate' => '2024-01-01',
            'endDate' => '2024-12-31',
        ], $array);
    }

    public function testToArrayWithNullDates(): void
    {
        $dateRange = DateRange::create(null, null);

        $array = $dateRange->toArray();

        self::assertSame([
            'startDate' => null,
            'endDate' => null,
        ], $array);
    }

    public function testToString(): void
    {
        $dateRange = DateRange::create(
            new \DateTimeImmutable('2024-01-01'),
            new \DateTimeImmutable('2024-12-31')
        );

        self::assertSame('2024-01-01 to 2024-12-31', (string) $dateRange);
    }
}
