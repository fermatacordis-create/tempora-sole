<?php

declare(strict_types=1);

namespace NotoriusVision\Tempora;

require_once dirname(__DIR__) . '/engine/boot.php';
require_once dirname(__DIR__) . '/engine/web/Host.php'; // TYPO3 mira esta clase antes de que valga la carga automática.

use Psr\Http\Message\ServerRequestInterface;
use Tempora\Web\Host;
use Tempora\Web\Kit;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Configuration\Features;
use TYPO3\CMS\Core\Crypto\HashService;
use TYPO3\CMS\Core\FormProtection\FormProtectionFactory;
use TYPO3\CMS\Core\Registry;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\SystemResource\Publishing\SystemResourcePublisherInterface;
use TYPO3\CMS\Core\SystemResource\SystemResourceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\PathUtility;

/** Lo que Tempora necesita de TYPO3. */
final class Typo3Host implements Host
{
    private const SPACE = 'tempora';

    private ?ServerRequestInterface $request = null;

    public function __construct(
        private readonly Registry $registry,
        private readonly SiteFinder $sites,
        private readonly UriBuilder $uris,
        private readonly FormProtectionFactory $forms,
        private readonly CacheManager $caches,
        private readonly Features $features,
        private readonly HashService $hash,
    ) {}

    public function start(bool $admin, ?ServerRequestInterface $request = null): void
    {
        $this->request = $request;
        Kit::start($this, $admin);
    }

    public function get(string $key): mixed
    {
        return $this->registry->get(self::SPACE, $key);
    }

    public function set(string $key, mixed $value): void
    {
        $value === null ? $this->registry->remove(self::SPACE, $key) : $this->registry->set(self::SPACE, $key, $value);
    }

    public function forget(): void
    {
        $this->registry->removeAllByNamespace(self::SPACE);
    }

    public function locale(): string
    {
        $locale = Kit::isAdmin() ? ($GLOBALS['LANG'] ?? null)?->getLocale() : $this->request?->getAttribute('language')?->getLocale();

        return (string) $locale?->getName() ?: 'en';
    }

    public function timezone(): string
    {
        return ($GLOBALS['TYPO3_CONF_VARS']['SYS']['phpTimeZone'] ?? '') ?: date_default_timezone_get();
    }

    public function homeUrl(): string
    {
        $sites = $this->sites->getAllSites();
        $site = $this->request?->getAttribute('site');
        $base = $site !== null && isset($sites[$site->getIdentifier()]) ? $site->getBase() : (reset($sites) ?: null)?->getBase();
        $url = $base === null || $base->getHost() === ''
            ? rtrim((string) $this->request?->getAttribute('normalizedParams')?->getRequestHost(), '/') . '/' . ltrim((string) $base, '/')
            : (string) $base;

        return rtrim($url, '/') . '/';
    }

    public function adminUrl(array $args): string
    {
        return (string) $this->uris->buildUriFromRoute('web_tempora', $args);
    }

    public function assetUrl(string $file): string
    {
        $path = 'EXT:tempora/Resources/Public/' . $file;
        if (interface_exists(SystemResourcePublisherInterface::class)) { // TYPO3 14
            return (string) GeneralUtility::makeInstance(SystemResourcePublisherInterface::class)
                ->generateUri(GeneralUtility::makeInstance(SystemResourceFactory::class)->createPublicResource($path), $this->request);
        }

        return PathUtility::getPublicResourceWebPath($path);
    }

    public function tokenField(): string
    {
        return '<input type="hidden" name="tempora_token" value="' . htmlspecialchars($this->forms->createForType('backend')->generateToken('tempora')) . '" />';
    }

    public function tokenIsValid(): bool
    {
        return is_string($_POST['tempora_token'] ?? null) && $this->forms->createForType('backend')->validateToken($_POST['tempora_token'], 'tempora');
    }

    public function userId(): string
    {
        return (string) ($GLOBALS['BE_USER']->user['uid'] ?? '');
    }

    public function secret(): string
    {
        return $this->hash->hmac('tempora', self::class);
    }

    /** TYPO3 no guarda nada de Tempora en su caché; las cachés de página entera escuchan este aviso. */
    public function purge(): void
    {
        $this->caches->flushCachesInGroup('pages');
    }

    public function nonce(): string
    {
        $on = Kit::isAdmin() || $this->features->isFeatureEnabled('security.frontend.enforceContentSecurityPolicy') || $this->features->isFeatureEnabled('security.frontend.reportContentSecurityPolicy');
        $nonce = $on ? $this->request?->getAttribute('nonce') : null;

        return $nonce === null ? '' : (method_exists($nonce, 'consume') ? $nonce->consume() : (string) $nonce);
    }
}
