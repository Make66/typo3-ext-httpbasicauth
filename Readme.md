# HTTP Basic Authentication for TYPO3

Fork of [christophlehmann/httpbasicauth](https://github.com/christophlehmann/httpbasicauth), published as `taketool/httpbasicauth`.

* Supports TYPO3 12.4 LTS, 13.4 LTS and 14.3 LTS (PHP 8.1+, TYPO3 14 needs PHP 8.2+)
* For TYPO3 9.5 – 11.5 use version 2.x

## Site Configuration

![site configuration](https://raw.githubusercontent.com/Make66/typo3-ext-httpbasicauth/master/Documentation/configuration.png)

## Application contexts (extension configuration)

In *Admin Tools > Settings > Extension Configuration > httpbasicauth* you can limit in which TYPO3 application contexts HTTP basic auth is active at all, independent of the site configuration:

* **Enabled application contexts** (`enabledContexts`): comma-separated list; basic auth only runs in these contexts. Empty (default) means all contexts.
* **Disabled application contexts** (`disabledContexts`): comma-separated list; basic auth never runs in these contexts. Takes precedence over the enabled contexts.

A context also matches its sub-contexts: `Production` covers `Production` and `Production/Staging`, while `Production/Staging` only covers staging.

Examples:

* Protect only staging: `enabledContexts = Production/Staging`
* Protect everything except live and local development: `disabledContexts = Production/Live, Development`

The same values can be set in `config/system/settings.php` or `additional.php`:

```php
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['httpbasicauth']['enabledContexts'] = 'Production/Staging';
```

## Webserver environment

You may need to add `SetEnvIf Authorization .+ HTTP_AUTHORIZATION=$0` to your `.htaccess` to make it work, see #6
