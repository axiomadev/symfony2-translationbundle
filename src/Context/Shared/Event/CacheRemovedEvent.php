<?php

namespace Axioma\TranslationBundle\Context\Shared\Event;

use Symfony\Contracts\EventDispatcher\Event;

class CacheRemovedEvent extends Event
{
    public const TYPE_CACHE_REMOVED = 'axioma.translation.cache_removed';
}
