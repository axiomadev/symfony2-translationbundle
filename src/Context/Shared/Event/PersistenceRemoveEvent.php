<?php
/**
 * Translation bundle remove event
 */

namespace Axioma\TranslationBundle\Context\Shared\Event;

use Symfony\Contracts\EventDispatcher\Event;

/**
 * Translation persistence persist events
 *
 * @author     Aleksandr Borodulin <sashaborodulin@gmail.com>
 */
class PersistenceRemoveEvent extends Event
{
    public const TYPE_POST_REMOVE = 'translation.persistence.post_remove';

    private string $domain;
    private string $locale;
    private string $key;

    public function __construct(string $domain, string $locale, string $key)
    {
        $this->domain = $domain;
        $this->locale = $locale;
        $this->key = $key;
    }

    public function getDomain(): string
    {
        return $this->domain;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getKey(): string
    {
        return $this->key;
    }
}
