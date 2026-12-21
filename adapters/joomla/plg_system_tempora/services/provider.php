<?php

/**
 * @package  Tempora
 * @license  GPL-2.0-or-later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;
use NotoriusVision\Plugin\System\Tempora\Extension\Tempora;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(PluginInterface::class, static function (Container $container): PluginInterface {
            $plugin = new Tempora($container->get(DispatcherInterface::class), (array) PluginHelper::getPlugin('system', 'tempora'));
            $plugin->setApplication(Factory::getApplication());

            return $plugin;
        });
    }
};
