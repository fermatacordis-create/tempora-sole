<?php

/**
 * @package  Tempora
 * @license  GPL-2.0-or-later
 */

namespace NotoriusVision\Component\Tempora\Administrator;

defined('_JEXEC') or die;

require_once dirname(__DIR__) . '/engine/boot.php';

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Cache\CacheControllerFactoryInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Tempora\Web\Host;

/** Lo que Tempora necesita de Joomla. */
final class JoomlaHost implements Host
{
    /** @var array<string, mixed>|null */
    private static ?array $store = null;

    public function __construct(private readonly CMSApplicationInterface $app) {}

    private function db(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }

    public function get(string $key): mixed
    {
        if (self::$store === null) {
            $db = $this->db();
            $rows = $db->setQuery($db->getQuery(true)->select($db->quoteName(['name', 'value']))->from($db->quoteName('#__tempora_store')))->loadAssocList('name', 'value') ?: [];
            self::$store = array_map(static fn (string $json): mixed => json_decode($json, true), $rows);
        }

        return self::$store[$key] ?? null;
    }

    public function set(string $key, mixed $value): void
    {
        $this->get($key);
        $db = $this->db();
        $table = $db->quoteName('#__tempora_store');
        $db->setQuery($db->getQuery(true)->delete($table)->where($db->quoteName('name') . ' = ' . $db->quote($key)))->execute();
        unset(self::$store[$key]);
        if ($value !== null) {
            self::$store[$key] = $value;
            $row = (object) ['name' => $key, 'value' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)];
            $db->insertObject('#__tempora_store', $row);
        }
    }

    public function locale(): string
    {
        return $this->app->getLanguage()->getTag();
    }

    public function timezone(): string
    {
        return (string) $this->app->get('offset', 'UTC');
    }

    public function homeUrl(): string
    {
        return Uri::root();
    }

    public function adminUrl(array $args): string
    {
        return Uri::base() . 'index.php?' . http_build_query(['option' => 'com_tempora'] + $args);
    }

    public function assetUrl(string $file): string
    {
        return Uri::root(true) . '/media/com_tempora/' . $file;
    }

    public function tokenField(): string
    {
        return HTMLHelper::_('form.token');
    }

    public function tokenIsValid(): bool
    {
        return Session::checkToken('post');
    }

    public function userId(): string
    {
        return (string) (int) ($this->app->getIdentity()->id ?? 0);
    }

    public function secret(): string
    {
        return (string) $this->app->get('secret');
    }

    public function purge(): void
    {
        try {
            Factory::getContainer()->get(CacheControllerFactoryInterface::class)->createCacheController('callback', ['defaultgroup' => 'page', 'cachebase' => JPATH_ROOT . '/cache'])->clean('page');
        } catch (\Throwable) {
            // Sin caché de páginas no hay nada que vaciar.
        }
    }

    public function nonce(): string
    {
        return (string) $this->app->get('csp_nonce', '');
    }
}
