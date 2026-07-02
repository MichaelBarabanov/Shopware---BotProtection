<?php declare(strict_types=1);

namespace MichaBotProtection\Twig;

use MichaBotProtection\Service\TimeValidator;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class BotProtectionTwigExtension extends AbstractExtension
{
    public function __construct(
        private readonly TimeValidator $timeValidator
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('michaBotProtectionToken', fn (): string => $this->timeValidator->generateToken()),
        ];
    }
}
