<?php

declare(strict_types=1);

namespace NotoriusVision\Tempora\Model;

require_once __DIR__ . '/../engine/boot.php';

use Magento\Backend\Model\Auth\Session as AdminSession;
use Magento\Backend\Model\UrlInterface as AdminUrl;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as Categories;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as Products;
use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Event\ManagerInterface as Events;
use Magento\Framework\FlagManager;
use Magento\Framework\Locale\ResolverInterface as Locale;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\View\Asset\Repository as Assets;
use Magento\PageCache\Model\Config as PageCache;
use Magento\Store\Model\StoreManagerInterface;
use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;
use Tempora\Web\Host;
use Tempora\Web\Kit;
use Tempora\Web\Shop;

/** Lo que Tempora necesita de Magento. */
class MagentoHost implements Host, Shop
{
    /** @var array<string, string> Diseño e idioma de la página que se está enviando. */
    private array $design = [];

    public function __construct(
        private readonly FlagManager $flags,
        private readonly Locale $locale,
        private readonly TimezoneInterface $timezone,
        private readonly StoreManagerInterface $stores,
        private readonly AdminUrl\Proxy $adminUrl,
        private readonly AdminSession\Proxy $adminSession,
        private readonly Assets $assets,
        private readonly FormKey $formKey,
        private readonly DeploymentConfig $config,
        private readonly PageCache $pageCache,
        private readonly Events $events,
        private readonly ObjectManagerInterface $objects,
    ) {}

    public function start(bool $admin): void
    {
        Kit::start($this, $admin);
    }

    /** Una página que sale de la caché no carga el diseño de la tienda: se lee de las direcciones que ya lleva dentro. */
    public function designFrom(string $html): void
    {
        $this->design = preg_match('~/(frontend)/([\w-]+/[\w-]+)/([a-z]{2,3}(?:_[A-Z][a-z]{3})?_[A-Z]{2})/~', str_replace('\/', '/', $html), $m)
            ? ['area' => $m[1], 'theme' => $m[2], 'locale' => $m[3]] : [];
    }

    public function get(string $key): mixed
    {
        return $this->flags->getFlagData(self::flag($key));
    }

    public function set(string $key, mixed $value): void
    {
        $value === null ? $this->flags->deleteFlag(self::flag($key)) : $this->flags->saveFlag(self::flag($key), $value);
    }

    private static function flag(string $key): string
    {
        return str_starts_with($key, 'tempora_') ? $key : 'tempora_' . $key;
    }

    public function locale(): string
    {
        return (string) $this->locale->getLocale();
    }

    public function timezone(): string
    {
        return (string) $this->timezone->getConfigTimezone();
    }

    public function homeUrl(): string
    {
        return $this->stores->getDefaultStoreView()->getBaseUrl();
    }

    public function adminUrl(array $args): string
    {
        return $this->adminUrl->getUrl('tempora/schedule/index', $args === [] ? [] : ['_query' => $args]);
    }

    public function assetUrl(string $file): string
    {
        return $this->assets->getUrlWithParams('NotoriusVision_Tempora::' . $file, $this->design);
    }

    /** Magento comprueba este campo, y la clave de la dirección, antes de llamar al controlador. */
    public function tokenField(): string
    {
        return '<input type="hidden" name="form_key" value="' . htmlspecialchars($this->formKey->getFormKey()) . '" />';
    }

    public function tokenIsValid(): bool
    {
        return is_string($_POST['form_key'] ?? null) && hash_equals($this->formKey->getFormKey(), $_POST['form_key']);
    }

    public function userId(): string
    {
        return (string) (int) $this->adminSession->getUser()?->getId();
    }

    public function secret(): string
    {
        return (string) $this->config->get('crypt/key');
    }

    /** La caché propia de Magento no guarda nada de Tempora: solo hace falta con Varnish. */
    public function purge(): void
    {
        if ($this->pageCache->isEnabled() && (int) $this->pageCache->getType() === PageCache::VARNISH) {
            $this->events->dispatch('adminhtml_cache_flush_system');
        }
    }

    public function nonce(): string
    {
        // Desde Magento 2.4.7. En la web, un permiso distinto en cada visita no casa con las páginas guardadas.
        $provider = 'Magento\Csp\Helper\CspNonceProvider';

        return Kit::isAdmin() && class_exists($provider) ? (string) $this->objects->get($provider)->generateNonce() : '';
    }

    /* La tienda. Lo del catálogo se pide solo al abrir la pantalla, no en cada página. */

    public function products(array $ids): array
    {
        return $ids === [] ? [] : $this->productNames(static fn ($list) => $list->addIdFilter($ids), count($ids));
    }

    /** Un paquete o un grupo no tienen precio propio: no se ofrecen, se eligen los productos que llevan dentro. */
    public function findProducts(string $text): array
    {
        $like = '%' . addcslashes($text, '\\%_') . '%';

        return $this->productNames(static fn ($list) => $list->addAttributeToFilter([['attribute' => 'name', 'like' => $like], ['attribute' => 'sku', 'like' => $like]])
            ->addAttributeToFilter('type_id', ['nin' => array_diff(Prices::WHOLE, ['configurable'])]), 20);
    }

    /** @return array<int, string> */
    private function productNames(callable $filter, int $limit): array
    {
        $list = $this->objects->create(Products::class)->create()->addAttributeToSelect('name')->setPageSize($limit)->setCurPage(1);
        $filter($list);
        $names = [];
        foreach ($list->setOrder('name', 'ASC')->getItems() as $product) {
            $names[(int) $product->getId()] = $product->getName() . ' (' . $product->getSku() . ')';
        }

        return $names;
    }

    /** Con el camino entero. */
    public function categories(): array
    {
        $names = $paths = [];
        foreach ($this->objects->create(Categories::class)->create()->addAttributeToSelect('name')->addAttributeToFilter('level', ['gt' => 1]) as $category) {
            $names[(int) $category->getId()] = (string) $category->getName();
            $paths[(int) $category->getId()] = explode('/', (string) $category->getPath());
        }
        $full = array_map(static fn (array $path): string => implode(' > ', array_filter(array_map(static fn (string $id): string => $names[(int) $id] ?? '', $path))), $paths);
        asort($full);

        return $full;
    }

    public function productUrl(int $id): string
    {
        $rewrite = $this->objects->get(UrlFinderInterface::class)->findOneByData([
            UrlRewrite::ENTITY_TYPE => 'product', UrlRewrite::ENTITY_ID => $id, UrlRewrite::STORE_ID => $this->stores->getDefaultStoreView()->getId(), UrlRewrite::REDIRECT_TYPE => 0,
        ]);

        return $this->homeUrl() . ($rewrite ? $rewrite->getRequestPath() : 'catalog/product/view/id/' . $id);
    }
}
