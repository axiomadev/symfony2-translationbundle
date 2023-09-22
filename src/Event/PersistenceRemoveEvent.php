<?php
/**
 * Translation bundle remove event
 */

namespace Axioma\TranslationBundle\Event;

use Symfony\Contracts\EventDispatcher\Event;

/**
 * Translation persistence persist events
 *
 * @author     Aleksandr Borodulin <sashaborodulin@gmail.com>
 */
class PersistenceRemoveEvent extends Event
{
    public const TYPE_POST_REMOVE = 'translation.persistence.post_remove';

    private string $catalogue;
    private string $locale;
    private string $key;

    public function __construct(string $catalogue, string $locale, string $key)
    {
        $this->catalogue = $catalogue;
        $this->locale = $locale;
        $this->key = $key;
    }

    public function getCatalogue(): string
    {
        return $this->catalogue;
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
