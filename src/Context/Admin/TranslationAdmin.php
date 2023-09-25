<?php

namespace Axioma\TranslationBundle\Context\Admin;

use Sonata\AdminBundle\Admin\AbstractAdmin;
use Sonata\AdminBundle\Route\RouteCollectionInterface;

class TranslationAdmin extends AbstractAdmin
{
    /**
     * @todo: remove this if it is possible
     */
    public $baseRouteName = 'axioma_translation_translation';
    public $baseRoutePattern = 'axioma/translation/translation';

    /**
     * @param RouteCollectionInterface $collection
     */
    public function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(['list']);
        $collection->add('add', 'add', [
            '_controller' => 'axioma.translation.controller.translation::addAction',
        ]);
        $collection->add('update', 'update', [
            '_controller' => 'axioma.translation.controller.translation::updateAction',
        ]);
        $collection->add('remove', 'remove', [
            '_controller' => 'axioma.translation.controller.translation::removeAction',
        ]);
    }
}
