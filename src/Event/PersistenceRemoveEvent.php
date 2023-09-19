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

    private string $key;

    public function __construct(string $key)
    {
        $this->key = $key;
    }

    public function getKey(): string
    {
        return $this->key;
    }
}
