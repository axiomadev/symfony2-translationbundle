<?php

namespace Axioma\TranslationBundle\Context\Shared\Event;

class TranslationEvents
{
    public const CACHE_REMOVED = 'axioma.translation.cache_removed';
    public const POST_PERSIST = 'axioma.translation.post_persist';
    public const POST_REMOVE = 'axioma.translation.post_remove';
    public const POST_UPDATE = 'axioma.translation.post_update';
    public const ALIASES = [
        CacheRemovedEvent::class => self::CACHE_REMOVED,
        PersistencePersistEvent::class => self::POST_PERSIST,
        PersistenceRemoveEvent::class => self::POST_REMOVE,
        PersistenceUpdateEvent::class => self::POST_UPDATE,
    ];

    private function __construct()
    {
    }
}
