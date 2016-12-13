<?php
/**
 * Translation bundle persist event
 */

namespace Axioma\TranslationBundle\Event;

use Symfony\Component\EventDispatcher\Event;

/**
 * Translation persistence persist events
 *
 * @author     Aleksandr Borodulin <sashaborodulin@gmail.com>
 */
class PersistencePersistEvent extends Event
{
    const TYPE_POST_PERSIST = 'translation.persistence.post_persist';

    private $key;

    private $locales;

    /**
     * PersistenceEvent constructor.
     * @param string $key
     * @param array $locales
     */
    public function __construct($key, $locales)
    {
        $this->key = $key;
        $this->locales = $locales;
    }

    /**
     * @return string
     */
    public function getKey()
    {
        return $this->key;
    }

    /**
     * @return array
     */
    public function getLocales()
    {
        return $this->locales;
    }
}
