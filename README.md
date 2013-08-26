Axioma Translation Bundle
======================

Add common sonata interface to edit YAML translation files

Documentation
-------------


Main services:
```
  axioma.platform.admin.translation:
        class: Axioma\TranslationBundle\Admin\TranslationAdmin
        arguments: [null, null, null]
        tags:
            - { name: sonata.admin, manager_type: orm, group: 'Services', label: 'Translations' }
```