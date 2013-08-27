<?php
namespace Axioma\TranslationBundle\Admin;

use Sonata\AdminBundle\Admin\Admin;
use Sonata\AdminBundle\Form\FormMapper;

class TranslationAdmin extends Admin
{
    public function getIcon()
    {
        return 'flags.png';
    }

    protected $baseRouteName = 'translation';
    protected $baseRoutePattern = 'translation';

}