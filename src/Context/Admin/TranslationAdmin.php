<?php

namespace Axioma\TranslationBundle\Context\Admin;

use Sonata\AdminBundle\Admin\AbstractAdmin;
use Sonata\AdminBundle\Route\RouteCollectionInterface;

class TranslationAdmin extends AbstractAdmin
{
    public function __construct()
    {
        parent::__construct();
    }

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
    }

    protected function generateBaseRoutePattern(bool $isChildAdmin = false): string
    {
        return 'axioma/translation/translation';
    }

    protected function generateBaseRouteName(bool $isChildAdmin = false): string
    {
        return 'axioma_translation_translation';
    }
}
