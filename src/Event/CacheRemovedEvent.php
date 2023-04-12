<?php

namespace Axioma\TranslationBundle\Event;

use Symfony\Component\EventDispatcher\Event;

class CacheRemovedEvent extends Event
{
    const TYPE_CACHE_REMOVED = 'axioma.translation.cache_removed';
}
