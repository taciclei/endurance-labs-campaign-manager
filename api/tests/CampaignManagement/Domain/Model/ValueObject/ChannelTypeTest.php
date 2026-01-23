<?php

declare(strict_types=1);

namespace App\Tests\CampaignManagement\Domain\Model\ValueObject;

use App\CampaignManagement\Domain\Model\ValueObject\ChannelType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests for ChannelType Value Object.
 */
final class ChannelTypeTest extends TestCase
{
    public function testSocialMediaFactory(): void
    {
        $type = ChannelType::socialMedia();

        $this->assertInstanceOf(ChannelType::class, $type);
        $this->assertEquals('social_media', $type->getValue());
        $this->assertTrue($type->isSocialMedia());
        $this->assertFalse($type->isEmail());
        $this->assertEquals('Social Media', $type->getLabel());
    }

    public function testEmailFactory(): void
    {
        $type = ChannelType::email();

        $this->assertEquals('email', $type->getValue());
        $this->assertTrue($type->isEmail());
        $this->assertFalse($type->isWeb());
        $this->assertEquals('Email', $type->getLabel());
    }

    public function testWebFactory(): void
    {
        $type = ChannelType::web();

        $this->assertEquals('web', $type->getValue());
        $this->assertTrue($type->isWeb());
        $this->assertFalse($type->isQrCode());
        $this->assertEquals('Web', $type->getLabel());
    }

    public function testQrCodeFactory(): void
    {
        $type = ChannelType::qrCode();

        $this->assertEquals('qr_code', $type->getValue());
        $this->assertTrue($type->isQrCode());
        $this->assertFalse($type->isSms());
        $this->assertEquals('QR Code', $type->getLabel());
    }

    public function testSmsFactory(): void
    {
        $type = ChannelType::sms();

        $this->assertEquals('sms', $type->getValue());
        $this->assertTrue($type->isSms());
        $this->assertFalse($type->isSocialMedia());
        $this->assertEquals('SMS', $type->getLabel());
    }

    public function testFromStringValidValue(): void
    {
        $type = ChannelType::fromString('social_media');

        $this->assertEquals('social_media', $type->getValue());
        $this->assertTrue($type->isSocialMedia());
    }

    public function testFromStringThrowsExceptionForInvalidValue(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid channel type "invalid". Valid types are: social_media, email, web, qr_code, sms');

        ChannelType::fromString('invalid');
    }

    public function testEqualsReturnsTrueForSameType(): void
    {
        $type1 = ChannelType::socialMedia();
        $type2 = ChannelType::socialMedia();

        $this->assertTrue($type1->equals($type2));
    }

    public function testEqualsReturnsFalseForDifferentTypes(): void
    {
        $type1 = ChannelType::socialMedia();
        $type2 = ChannelType::email();

        $this->assertFalse($type1->equals($type2));
    }

    public function testToString(): void
    {
        $type = ChannelType::web();

        $this->assertEquals('web', (string) $type);
        $this->assertEquals('web', $type->__toString());
    }

    public function testGetValidTypes(): void
    {
        $validTypes = ChannelType::getValidTypes();

        $this->assertIsArray($validTypes);
        $this->assertCount(5, $validTypes);
        $this->assertContains('social_media', $validTypes);
        $this->assertContains('email', $validTypes);
        $this->assertContains('web', $validTypes);
        $this->assertContains('qr_code', $validTypes);
        $this->assertContains('sms', $validTypes);
    }

    public function testAllTypeCheckersReturnFalseForOtherTypes(): void
    {
        $type = ChannelType::email();

        $this->assertTrue($type->isEmail());
        $this->assertFalse($type->isSocialMedia());
        $this->assertFalse($type->isWeb());
        $this->assertFalse($type->isQrCode());
        $this->assertFalse($type->isSms());
    }

    public function testLabelsAreCorrect(): void
    {
        $this->assertEquals('Social Media', ChannelType::socialMedia()->getLabel());
        $this->assertEquals('Email', ChannelType::email()->getLabel());
        $this->assertEquals('Web', ChannelType::web()->getLabel());
        $this->assertEquals('QR Code', ChannelType::qrCode()->getLabel());
        $this->assertEquals('SMS', ChannelType::sms()->getLabel());
    }

    public function testValueObjectIsImmutable(): void
    {
        $type = ChannelType::web();

        // Value objects should be readonly, no setters available
        $this->assertEquals('web', $type->getValue());

        // Creating a new instance doesn't affect the original
        $newType = ChannelType::fromString('email');
        $this->assertEquals('web', $type->getValue());
        $this->assertEquals('email', $newType->getValue());
    }

    #[DataProvider('provideAllValidTypes')]
    public function testFromStringAcceptsAllValidTypes(string $typeValue): void
    {
        $type = ChannelType::fromString($typeValue);

        $this->assertEquals($typeValue, $type->getValue());
    }

    public static function provideAllValidTypes(): array
    {
        return [
            'social_media' => ['social_media'],
            'email' => ['email'],
            'web' => ['web'],
            'qr_code' => ['qr_code'],
            'sms' => ['sms'],
        ];
    }
}
