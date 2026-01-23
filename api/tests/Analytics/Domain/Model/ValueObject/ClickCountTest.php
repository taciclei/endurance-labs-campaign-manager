<?php

declare(strict_types=1);

namespace App\Tests\Analytics\Domain\Model\ValueObject;

use App\Analytics\Domain\Model\ValueObject\ClickCount;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Webmozart\Assert\InvalidArgumentException;

final class ClickCountTest extends TestCase
{
    public function testFromIntCreatesValidClickCount(): void
    {
        $count = ClickCount::fromInt(42);

        self::assertInstanceOf(ClickCount::class, $count);
        self::assertSame(42, $count->toInt());
    }

    public function testZeroCreatesZeroClickCount(): void
    {
        $count = ClickCount::zero();

        self::assertSame(0, $count->toInt());
        self::assertTrue($count->isZero());
    }

    public function testOneCreatesOneClickCount(): void
    {
        $count = ClickCount::one();

        self::assertSame(1, $count->toInt());
        self::assertFalse($count->isZero());
    }

    public function testFromIntThrowsExceptionForNegativeValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Click count cannot be negative');

        ClickCount::fromInt(-1);
    }

    public function testFromIntThrowsExceptionForExcessiveValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Click count exceeds maximum reasonable value');

        ClickCount::fromInt(1_000_000_001);
    }

    public function testAddCombinesTwoClickCounts(): void
    {
        $count1 = ClickCount::fromInt(10);
        $count2 = ClickCount::fromInt(20);

        $result = $count1->add($count2);

        self::assertSame(30, $result->toInt());
        // Original values unchanged (immutability)
        self::assertSame(10, $count1->toInt());
        self::assertSame(20, $count2->toInt());
    }

    public function testAddWithZero(): void
    {
        $count = ClickCount::fromInt(42);
        $zero = ClickCount::zero();

        $result = $count->add($zero);

        self::assertSame(42, $result->toInt());
    }

    public function testIncrementByOne(): void
    {
        $count = ClickCount::fromInt(10);

        $result = $count->increment();

        self::assertSame(11, $result->toInt());
        self::assertSame(10, $count->toInt()); // Immutability
    }

    public function testIncrementByCustomAmount(): void
    {
        $count = ClickCount::fromInt(10);

        $result = $count->increment(5);

        self::assertSame(15, $result->toInt());
    }

    public function testIncrementThrowsExceptionForNegativeAmount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Increment amount must be non-negative');

        $count = ClickCount::fromInt(10);
        $count->increment(-5);
    }

    public function testPercentageOfCalculatesCorrectPercentage(): void
    {
        $part = ClickCount::fromInt(25);
        $total = ClickCount::fromInt(100);

        $percentage = $part->percentageOf($total);

        self::assertSame(25.0, $percentage);
    }

    public function testPercentageOfWithRounding(): void
    {
        $part = ClickCount::fromInt(1);
        $total = ClickCount::fromInt(3);

        $percentage = $part->percentageOf($total);

        self::assertSame(33.33, $percentage); // Rounded to 2 decimals
    }

    public function testPercentageOfZeroTotal(): void
    {
        $part = ClickCount::fromInt(10);
        $total = ClickCount::zero();

        $percentage = $part->percentageOf($total);

        self::assertSame(0.0, $percentage); // Avoid division by zero
    }

    public function testPercentageOfZeroPart(): void
    {
        $part = ClickCount::zero();
        $total = ClickCount::fromInt(100);

        $percentage = $part->percentageOf($total);

        self::assertSame(0.0, $percentage);
    }

    public function testIsZeroReturnsTrueForZero(): void
    {
        $count = ClickCount::zero();

        self::assertTrue($count->isZero());
    }

    public function testIsZeroReturnsFalseForNonZero(): void
    {
        $count = ClickCount::fromInt(1);

        self::assertFalse($count->isZero());
    }

    public function testIsGreaterThan(): void
    {
        $count1 = ClickCount::fromInt(10);
        $count2 = ClickCount::fromInt(5);

        self::assertTrue($count1->isGreaterThan($count2));
        self::assertFalse($count2->isGreaterThan($count1));
        self::assertFalse($count1->isGreaterThan($count1));
    }

    public function testIsLessThan(): void
    {
        $count1 = ClickCount::fromInt(5);
        $count2 = ClickCount::fromInt(10);

        self::assertTrue($count1->isLessThan($count2));
        self::assertFalse($count2->isLessThan($count1));
        self::assertFalse($count1->isLessThan($count1));
    }

    public function testEquals(): void
    {
        $count1 = ClickCount::fromInt(42);
        $count2 = ClickCount::fromInt(42);
        $count3 = ClickCount::fromInt(43);

        self::assertTrue($count1->equals($count2));
        self::assertFalse($count1->equals($count3));
    }

    public function testCompareTo(): void
    {
        $count1 = ClickCount::fromInt(5);
        $count2 = ClickCount::fromInt(10);
        $count3 = ClickCount::fromInt(5);

        self::assertSame(-1, $count1->compareTo($count2)); // 5 < 10
        self::assertSame(1, $count2->compareTo($count1));  // 10 > 5
        self::assertSame(0, $count1->compareTo($count3));  // 5 == 5
    }

    public function testFormat(): void
    {
        $smallCount = ClickCount::fromInt(42);
        $largeCount = ClickCount::fromInt(1_234_567);

        // Default separator is space
        self::assertSame('42', $smallCount->format());
        self::assertSame('1 234 567', $largeCount->format());
    }

    public function testFormatWithCustomSeparators(): void
    {
        $count = ClickCount::fromInt(1_234_567);

        // With comma separator
        $formatted = $count->format(',');

        self::assertSame('1,234,567', $formatted);
    }

    #[DataProvider('validClickCountsProvider')]
    public function testValidClickCounts(int $value): void
    {
        $count = ClickCount::fromInt($value);

        self::assertSame($value, $count->toInt());
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function validClickCountsProvider(): iterable
    {
        yield 'Zero' => [0];
        yield 'One' => [1];
        yield 'Small number' => [42];
        yield 'Large number' => [1_000_000];
        yield 'Maximum allowed' => [1_000_000_000];
    }

    #[DataProvider('invalidClickCountsProvider')]
    public function testInvalidClickCountsThrowException(int $invalidValue): void
    {
        $this->expectException(InvalidArgumentException::class);

        ClickCount::fromInt($invalidValue);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function invalidClickCountsProvider(): iterable
    {
        yield 'Negative one' => [-1];
        yield 'Large negative' => [-1000];
        yield 'Exceeds max' => [1_000_000_001];
    }

    public function testClickCountIsImmutable(): void
    {
        $count = ClickCount::fromInt(10);
        $incremented = $count->increment(5);

        // Original unchanged
        self::assertSame(10, $count->toInt());
        // New instance created
        self::assertSame(15, $incremented->toInt());
        self::assertNotSame($count, $incremented);
    }

    public function testClickCountClassIsReadonly(): void
    {
        $reflection = new \ReflectionClass(ClickCount::class);

        self::assertTrue($reflection->isReadOnly(), 'ClickCount should be a readonly class');
    }

    public function testMultipleOperationsChaining(): void
    {
        $count = ClickCount::fromInt(10);

        $result = $count
            ->increment(5)        // 15
            ->add(ClickCount::fromInt(10))  // 25
            ->increment();        // 26

        self::assertSame(26, $result->toInt());
        self::assertSame(10, $count->toInt()); // Original unchanged
    }
}
