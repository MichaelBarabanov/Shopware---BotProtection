<?php declare(strict_types=1);

namespace MichaBotProtection\Service;

use Symfony\Component\HttpFoundation\Request;

class HoneypotValidator
{
    /**
     * Field name is intentionally generic ("website") so form filling bots
     * pick it up. None of the protected core forms contain a real field
     * with this name.
     */
    final public const FIELD_NAME = 'micha_bp_website';

    public function isFilled(Request $request): bool
    {
        $value = $request->request->get(self::FIELD_NAME);

        return \is_string($value) && trim($value) !== '';
    }
}
