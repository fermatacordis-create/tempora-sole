<?php

declare(strict_types=1);

namespace Drupal\tempora;

require_once __DIR__ . '/../engine/boot.php';

use Drupal\Core\Access\CsrfTokenGenerator;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\KeyValueStore\KeyValueFactoryInterface;
use Drupal\Core\KeyValueStore\KeyValueStoreInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\PrivateKey;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Site\Settings;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\RequestStack;
use Tempora\Web\Host;
use Tempora\Web\Kit;

/**
 * Lo que Tempora necesita de Drupal.
 */
final class DrupalHost implements Host {

  /**
   * Las páginas en caché que llevan algo de Tempora se renuevan con esta etiqueta.
   */
  public const CACHE_TAG = 'tempora';

  private readonly KeyValueStoreInterface $store;

  public function __construct(
    KeyValueFactoryInterface $keyValue,
    private readonly LanguageManagerInterface $languages,
    private readonly ConfigFactoryInterface $config,
    private readonly CsrfTokenGenerator $csrf,
    private readonly AccountProxyInterface $user,
    private readonly PrivateKey $privateKey,
    private readonly ModuleExtensionList $modules,
    private readonly CacheTagsInvalidatorInterface $tags,
    private readonly RequestStack $requests,
  ) {
    $this->store = $keyValue->get('tempora');
  }

  public function start(bool $admin): void {
    Kit::start($this, $admin);
  }

  public function get(string $key): mixed {
    return $this->store->get($key);
  }

  public function set(string $key, mixed $value): void {
    $value === NULL ? $this->store->delete($key) : $this->store->set($key, $value);
  }

  public function locale(): string {
    return $this->languages->getCurrentLanguage()->getId();
  }

  public function timezone(): string {
    return (string) $this->config->get('system.date')->get('timezone.default');
  }

  public function homeUrl(): string {
    return Url::fromRoute('<front>', [], ['absolute' => TRUE])->toString(TRUE)->getGeneratedUrl();
  }

  public function adminUrl(array $args): string {
    return Url::fromRoute('tempora.admin', [], ['query' => $args])->toString(TRUE)->getGeneratedUrl();
  }

  public function assetUrl(string $file): string {
    return $this->requests->getCurrentRequest()->getBasePath() . '/' . $this->modules->getPath('tempora') . '/engine/assets/' . $file;
  }

  public function tokenField(): string {
    return '<input type="hidden" name="tempora_token" value="' . htmlspecialchars($this->csrf->get('tempora')) . '" />';
  }

  public function tokenIsValid(): bool {
    return is_string($_POST['tempora_token'] ?? NULL) && $this->csrf->validate($_POST['tempora_token'], 'tempora');
  }

  public function userId(): string {
    return (string) $this->user->id();
  }

  public function secret(): string {
    return $this->privateKey->get() . Settings::getHashSalt();
  }

  public function purge(): void {
    $this->tags->invalidateTags([self::CACHE_TAG]);
  }

  public function nonce(): string {
    return '';
  }

}
