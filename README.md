Axioma Settings Bundle
======================

The Bundle adds support to manage your settings.

Documentation
-------------

This bundle uses Doctrine array cache to cache settings.


Admin service:
```
   axioma.settings.admin.settings:
      class: Axioma\SettingsBundle\Admin\SettingsAdmin
      tags:
        - { name: sonata.admin, manager_type: orm, group: Services, label: Settings }
      arguments: [null, Axioma\Entity\Settings, SonataAdminBundle:CRUD]
```

Main services:
```
    axioma.settings.cache_provider:
        class: Doctrine\Common\Cache\ArrayCache
        calls:
            - [setNamespace, ['settings']]

    axioma.settings:
        class: Axioma\SettingsBundle\Core\SettingsLoader
        arguments: [@doctrine.orm.default_entity_manager, @axioma.settings.cache_provider]
```