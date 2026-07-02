<?php declare(strict_types=1);

namespace MichaBotProtection\Core\Content\BlockedAttempt;

use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

class BlockedAttemptDefinition extends EntityDefinition
{
    final public const ENTITY_NAME = 'micha_bot_protection_attempt';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return BlockedAttemptEntity::class;
    }

    public function getCollectionClass(): string
    {
        return BlockedAttemptCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey(), new Required()),
            (new StringField('endpoint', 'endpoint', 64))->addFlags(new Required()),
            (new StringField('reason', 'reason', 32))->addFlags(new Required()),
            new StringField('ip_address', 'ipAddress', 45),
            new StringField('session_hash', 'sessionHash', 64),
            new StringField('user_agent', 'userAgent'),
        ]);
    }
}
