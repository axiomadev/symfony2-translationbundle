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

1. Download TranslationBundle via composer
2. Enable the Bundle
3. Install assets
4. (Optionally) Change group for sonata dashboard
5. (Optionally) Change label for sonata dashboard

***

#### Add line to the block "require":

```yaml
"axioma/translation-bundle": "dev-master"
```

#### Add block "repositories" if not exists or add line to existing:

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

#### Run composer

```bash
composer update axioma/translation-bundle
```

#### Enable bundle in AppKernel.php

```php
new Axioma\TranslationBundle\TranslationBundle(),
```

#### Install new assets

```bash
php app/console assets:publish web --symlink
```

#### Run translation extract command on each bundle

```bash
php app/console bcc:trans:update --force en CoreBundle --output-format=yml
```

#### Add routes
:bangbang: *IMPORTANT:* Route should be added BEFORE sonata admin routes (in the beginning of the file)

```yaml
translation:
    resource: "@TranslationBundle/Resources/config/routing.yml"
    prefix:   /
```

#### (Optionally) Add parameter to your services.yml

```yaml
axioma.translation.admin.group: 'Services'
```

#### (Optionally) Add parameter to your services.yml

```yaml
axioma.translation.admin.label: 'Translations'
```