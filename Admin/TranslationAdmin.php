<?php
namespace Axioma\TranslationBundle\Admin;

use Sonata\AdminBundle\Admin\AbstractAdmin;
use Sonata\AdminBundle\Form\FormMapper;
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
    }
}