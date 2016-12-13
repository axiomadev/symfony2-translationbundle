<?php
/**
 * Translation bundle remove event
 */

namespace Axioma\TranslationBundle\Event;

use Symfony\Component\EventDispatcher\Event;

/**
 * Translation persistence persist events
 *
 * @author     Aleksandr Borodulin <sashaborodulin@gmail.com>
 */
class PersistenceRemoveEvent extends Event
{
    const TYPE_POST_REMOVE = 'translation.persistence.post_remove';

    private $key;

    /**
     * PersistenceEvent constructor.
     * @param string $key
     */
    public function __construct($key)
    {
        $this->key = $key;
    }

    /**
     * @return string
     */
    public function getKey()
    {
        return $this->key;
    }
}
