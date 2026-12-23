# HTTP Basic Authentication for TYPO3

* Supports TYPO3 12.4 LTS, 13.4 LTS and 14.3 LTS (PHP 8.1+, TYPO3 14 needs PHP 8.2+)
* For TYPO3 9.5 – 11.5 use version 2.x

## Site Configuration

![site configuration](https://raw.githubusercontent.com/christophlehmann/httpbasicauth/master/Documentation/configuration.png)

## Webserver environment

You may need to add `SetEnvIf Authorization .+ HTTP_AUTHORIZATION=$0` to your `.htaccess` to make it work, see #6
