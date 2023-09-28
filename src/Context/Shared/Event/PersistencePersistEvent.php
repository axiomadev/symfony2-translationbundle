<?php
/**
 * Translation bundle persist event
 */

namespace Axioma\TranslationBundle\Context\Shared\Event;

use Symfony\Contracts\EventDispatcher\Event;

/**
 * Translation persistence persist events
 *
 * @author     Aleksandr Borodulin <sashaborodulin@gmail.com>
 */
class PersistencePersistEvent extends Event
{
    public const TYPE_POST_PERSIST = 'translation.persistence.post_persist';

    private string $domain;
    private string $locale;
    private string $key;
    private string $value;

    public function __construct(string $domain, string $locale, string $key, string $value)
    {
        $this->domain = $domain;
        $this->locale = $locale;
        $this->key = $key;
        $this->value = $value;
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

    public function getValue(): string
    {
        return $this->value;
    }
}
