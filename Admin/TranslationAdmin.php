<?php
namespace Axioma\TranslationBundle\Admin;

use Sonata\AdminBundle\Admin\Admin;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Route\RouteCollection;

class TranslationAdmin extends Admin
{
    /**
     * @todo: remove this if it is possible
     */
    public $baseRouteName = 'axioma_translation_translation';
    public $baseRoutePattern = 'axioma/translation/translation';

    /**
     * @deprecated unused for sonata 2.3 by October 2014
     *
     * @return string
     */
    public function getIcon()
    {
        return 'bundles/translation/icons/translation.png';
    }

    /**
     * @param RouteCollection $collection
     */
    public function configureRoutes(RouteCollection $collection)
    {
        $collection->clearExcept(['list', 'create', 'edit']);
    }
}
