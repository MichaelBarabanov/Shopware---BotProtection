<?php declare(strict_types=1);

namespace MichaBotProtection\Core\Content\BlockedAttempt;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<BlockedAttemptEntity>
 */
class BlockedAttemptCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return BlockedAttemptEntity::class;
    }
}
