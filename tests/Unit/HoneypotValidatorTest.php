<?php declare(strict_types=1);

namespace MichaBotProtection\Tests\Unit;

use MichaBotProtection\Service\HoneypotValidator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

class HoneypotValidatorTest extends TestCase
{
    private HoneypotValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new HoneypotValidator();
    }

    public function testMissingFieldIsNotABot(): void
    {
        $request = Request::create('/form/contact', 'POST', ['email' => 'user@example.com']);

        static::assertFalse($this->validator->isFilled($request));
    }

    public function testEmptyFieldIsNotABot(): void
    {
        $request = Request::create('/form/contact', 'POST', [HoneypotValidator::FIELD_NAME => '']);

        static::assertFalse($this->validator->isFilled($request));
    }

    public function testWhitespaceOnlyFieldIsNotABot(): void
    {
        $request = Request::create('/form/contact', 'POST', [HoneypotValidator::FIELD_NAME => '   ']);

        static::assertFalse($this->validator->isFilled($request));
    }

    public function testFilledFieldIsABot(): void
    {
        $request = Request::create('/form/contact', 'POST', [HoneypotValidator::FIELD_NAME => 'https://spam.example']);

        static::assertTrue($this->validator->isFilled($request));
    }
}
