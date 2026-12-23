<?php
declare(strict_types=1);
namespace Lemming\Httpbasicauth\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class BasicAuth implements MiddlewareInterface
{

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $site = $request->getAttribute('site');
        if (!$site instanceof Site) {
            return $handler->handle($request);
        }

        if (!$this->isBasicAuthenticationEnabled($site)) {
            return $handler->handle($request);
        }

        if (!$this->isEnabledForApplicationContext((string)Environment::getContext())) {
            return $handler->handle($request);
        }

        if ($this->isAccessGrantedForDeveloperIps($site) && $this->isVisitorIpMatchingDeveloperIpMask($request)) {
            return $handler->handle($request);
        }

        if ($this->isAccessGrantedForBackendUsers($site) && $this->isVisitorABackendUser()) {
            return $handler->handle($request);
        }

        $authorizationHeaderCredentials = $this->getCredentialsFromAuthorizationHeader($request);
        if ($authorizationHeaderCredentials && in_array($authorizationHeaderCredentials, $this->getCredentials($site), true)) {
            return $handler->handle($request);
        }

        return new HtmlResponse('Not authorized', 401, ['WWW-Authenticate' => 'Basic realm="Not authorized"']);
    }

    protected function isBasicAuthenticationEnabled(Site $site): bool
    {
        try {
            return (bool)$site->getAttribute('basicauth_enabled');
        } catch (\InvalidArgumentException) {
            // Attribute does not exist
            return false;
        }
    }

    /**
     * Checks the global extension configuration: basic auth is active when the context matches
     * "enabledContexts" (or that list is empty) and does not match "disabledContexts".
     */
    protected function isEnabledForApplicationContext(string $applicationContext): bool
    {
        $enabledContexts = $this->getContextList('enabledContexts');
        $disabledContexts = $this->getContextList('disabledContexts');

        if ($this->matchesAnyContext($applicationContext, $disabledContexts)) {
            return false;
        }
        return $enabledContexts === [] || $this->matchesAnyContext($applicationContext, $enabledContexts);
    }

    /**
     * A configured context matches itself and its sub-contexts: "Production" matches
     * "Production" and "Production/Staging", but not "ProductionX".
     */
    protected function matchesAnyContext(string $applicationContext, array $configuredContexts): bool
    {
        foreach ($configuredContexts as $configuredContext) {
            if ($applicationContext === $configuredContext
                || str_starts_with($applicationContext, $configuredContext . '/')
            ) {
                return true;
            }
        }
        return false;
    }

    protected function getContextList(string $path): array
    {
        try {
            $value = GeneralUtility::makeInstance(ExtensionConfiguration::class)->get('httpbasicauth', $path);
        } catch (\Exception) {
            // Extension not configured yet or option missing: no restriction
            return [];
        }
        $contexts = array_map(
            static fn(string $context): string => rtrim($context, '/'),
            GeneralUtility::trimExplode(',', (string)$value, true)
        );
        return array_values(array_filter($contexts, static fn(string $context): bool => $context !== ''));
    }

    protected function isAccessGrantedForDeveloperIps(Site $site): bool
    {
        try {
            return (bool)$site->getAttribute('basicauth_allow_devipmask');
        } catch (\InvalidArgumentException) {
            // Attribute does not exist
            return false;
        }
    }

    protected function isVisitorIpMatchingDeveloperIpMask(ServerRequestInterface $request): bool
    {
        $normalizedParams = $request->getAttribute('normalizedParams');
        if (!$normalizedParams instanceof NormalizedParams) {
            return false;
        }
        return GeneralUtility::cmpIP(
            $normalizedParams->getRemoteAddress(),
            $GLOBALS['TYPO3_CONF_VARS']['SYS']['devIPmask']
        );
    }

    protected function isAccessGrantedForBackendUsers(Site $site): bool
    {
        try {
            return (bool)$site->getAttribute('basicauth_allow_beuser');
        } catch (\InvalidArgumentException) {
            // Attribute does not exist
            return false;
        }
    }

    protected function isVisitorABackendUser(): bool
    {
        $context = GeneralUtility::makeInstance(Context::class);
        return $context->getPropertyFromAspect('backend.user', 'id') > 0;
    }

    protected function getCredentialsFromAuthorizationHeader(ServerRequestInterface $request): ?string
    {
        if (preg_match("/Basic\s+(.*)$/i", $request->getHeaderLine("Authorization"), $matches)) {
            $credentials = base64_decode($matches[1]);
            $usernamePasswordSeparator = ':';
            if (str_contains($credentials, $usernamePasswordSeparator)
                && !str_starts_with($credentials, $usernamePasswordSeparator)
            ) {
                return $credentials;
            }
        }
        return null;
    }

    protected function getCredentials(Site $site): array
    {
        try {
            $credentials = GeneralUtility::trimExplode(
                LF,
                $site->getAttribute('basicauth_credentials'),
                true
            );
            return $credentials;
        } catch (\InvalidArgumentException) {
            // Attribute does not exist
            return [];
        }
    }
}
