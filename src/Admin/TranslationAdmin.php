<?php
namespace Axioma\TranslationBundle\Admin;

use Axioma\CryptoPSPAdminBundle\Controller\Extension\GatewayBalance\BalanceController;
use Axioma\TranslationBundle\Controller\TranslationController;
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
        $collection->add('add', 'add', [
            '_controller' => TranslationController::class.'::addAction',
        ]);
        $collection->add('update', 'update', [
            '_controller' => TranslationController::class.'::updateAction',
        ]);
        $collection->add('remove', 'remove', [
            '_controller' => TranslationController::class.'::removeAction',
        ]);
    }
}