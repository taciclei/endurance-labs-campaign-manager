<?php

declare(strict_types=1);

namespace App\Tests\Validator;

use App\Validator\ValidBitlink;
use App\Validator\ValidBitlinkValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Violation\ConstraintViolationBuilderInterface;

final class ValidBitlinkValidatorTest extends TestCase
{
    private ValidBitlinkValidator $validator;
    private ExecutionContextInterface $context;

    protected function setUp(): void
    {
        $this->validator = new ValidBitlinkValidator();
        $this->context = $this->createMock(ExecutionContextInterface::class);
        $this->validator->initialize($this->context);
    }

    public function testValidBitlinks(): void
    {
        $constraint = new ValidBitlink();

        // No violation should be added for valid bitlinks
        $this->context
            ->expects(self::never())
            ->method('buildViolation');

        // Standard Bitly format
        $this->validator->validate('bit.ly/3xYzAbc', $constraint);

        // Short Bitly format
        $this->validator->validate('j.mp/abc123', $constraint);

        // Custom domain
        $this->validator->validate('custom-domain.com/shortlink', $constraint);

        // With numbers and dashes
        $this->validator->validate('bit.ly/2024-campaign', $constraint);

        // Underscore in path
        $this->validator->validate('bit.ly/my_link_123', $constraint);
    }

    public function testNullAndEmptyValues(): void
    {
        $constraint = new ValidBitlink();

        $this->context
            ->expects(self::never())
            ->method('buildViolation');

        // Null should be valid (use NotBlank if required)
        $this->validator->validate(null, $constraint);

        // Empty string should be valid
        $this->validator->validate('', $constraint);
    }

    #[DataProvider('getInvalidBitlinks')]
    public function testInvalidBitlinks(string $invalidBitlink): void
    {
        $constraint = new ValidBitlink();

        $violationBuilder = $this->createMock(ConstraintViolationBuilderInterface::class);
        $violationBuilder
            ->expects(self::once())
            ->method('setParameter')
            ->with('{{ value }}', $invalidBitlink)
            ->willReturnSelf();
        $violationBuilder
            ->expects(self::once())
            ->method('addViolation');

        $this->context
            ->expects(self::once())
            ->method('buildViolation')
            ->with($constraint->message)
            ->willReturn($violationBuilder);

        $this->validator->validate($invalidBitlink, $constraint);
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function getInvalidBitlinks(): iterable
    {
        yield 'no slash' => ['bitly3xYzAbc'];
        yield 'full URL with protocol' => ['https://bit.ly/3xYzAbc'];
        yield 'just domain' => ['bit.ly'];
        yield 'slash only' => ['bit.ly/'];
        yield 'multiple slashes' => ['bit.ly/some/path'];
        yield 'spaces' => ['bit.ly/has space'];
        yield 'special chars' => ['bit.ly/special@char'];
        yield 'query string' => ['bit.ly/link?param=value'];
        yield 'fragment' => ['bit.ly/link#fragment'];
    }

    public function testCustomMessage(): void
    {
        $customMessage = 'Custom error message';
        $constraint = new ValidBitlink($customMessage);

        self::assertSame($customMessage, $constraint->message);
    }
}
