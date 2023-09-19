<?php
/**
 * Translation bundle persist event
 */

namespace Axioma\TranslationBundle\Event;

use Symfony\Contracts\EventDispatcher\Event;

/**
 * Translation persistence persist events
 *
 * @author     Aleksandr Borodulin <sashaborodulin@gmail.com>
 */
class PersistencePersistEvent extends Event
{
    public const TYPE_POST_PERSIST = 'translation.persistence.post_persist';

    private string $key;

    private array $locales;

    public function __construct(string $key, array $locales)
    {
        $this->key = $key;
        $this->locales = $locales;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getLocales(): array
    {
        return $this->locales;
    }
}
