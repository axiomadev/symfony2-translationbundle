Axioma Translation Bundle
======================

Add common sonata interface to edit YAML translation files

Features
-------------

- Adds fully functional section to the SonataAdmin

Preview
-------------
![Translation Bundle](http://f.cl.ly/items/0r272T1L0V0E3U1v102D/Screen%20Shot%202014-04-30%20at%2013.33.20.png)

Installation
-------------

1. Add bundle into composer.json
2. And add axioma repository for all our bundles
3. Download TranslationBundle via composer
4. Enable the Bundle
5. Install assets
6. Extract translations
7. Add routes for bundle
8. (Optionally) Change group for sonata dashboard
9. (Optionally) Change label for sonata dashboard

***

#### 1. Add line to the block "require":

```yaml
"axioma/translation-bundle": "dev-master"
```

#### 2. Add "repositories" block if not exists or add line to existing:

```yaml
{
    "repositories": [
        {
            "type": "composer",
            "url": "http://packages.axioma.lv"
        }
    ]
}
```

#### 3. Run composer

```bash
composer update axioma/translation-bundle
```

#### 4. Enable bundles in AppKernel.php

```php
new Knp\Bundle\PaginatorBundle\KnpPaginatorBundle(),
new Axioma\TranslationBundle\TranslationBundle(),
```

#### 5. Install new assets

```bash
php app/console assets:install web --symlink
```

#### 6. Run translation extract command on each bundle

```bash
php app/console bcc:trans:update --force en CoreBundle --output-format=yml
```

#### 7. Add routes
:bangbang: *IMPORTANT:* Route should be added BEFORE sonata admin routes (in the beginning of the file)

```yaml
translation:
    resource: "@TranslationBundle/Resources/config/routing.yml"
    prefix:   /
```

#### 8. (Optionally) Add parameter to your services.yml

```yaml
axioma.translation.admin.group: 'Services'
```

#### 9. (Optionally) Add parameter to your services.yml

```yaml
axioma.translation.admin.label: 'Translations'
```

