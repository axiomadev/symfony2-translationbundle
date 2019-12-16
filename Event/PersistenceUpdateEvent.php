<?php
/**
 * Translation bundle update event
 */

namespace Axioma\TranslationBundle\Event;

use Symfony\Component\EventDispatcher\Event;

/**
 * Translation persistence update event
 *
 * @author     Aleksandr Borodulin <sashaborodulin@gmail.com>
 */
class PersistenceUpdateEvent extends Event
{
    const TYPE_POST_UPDATE = 'translation.persistence.post_update';

    private $key;

    private $locale;

    private $value;

    /**
     * PersistenceEvent constructor.
     * @param $key
     * @param $locale
     * @param $value
     */
    public function __construct($key, $locale = null, $value = null)
    {
        $this->key = $key;
        $this->locale = $locale;
        $this->value = $value;
    }

    /**
     * @return mixed
     */
    public function getKey()
    {
        return $this->key;
    }

    /**
     * @return mixed
     */
    public function getLocale()
    {
        return $this->locale;
    }

    /**
     * @return mixed
     */
    public function getValue()
    {
        return $this->value;
    }
}
