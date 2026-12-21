<?php

/**
 * @package  Tempora
 * @license  GPL-2.0-or-later
 */

namespace NotoriusVision\Plugin\System\Tempora\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;
use NotoriusVision\Component\Tempora\Administrator\JoomlaHost;
use Tempora\Web\Kit;

/** Añade a cada página de la web lo que toca hoy. */
final class Tempora extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return ['onAfterRender' => 'onAfterRender'];
    }

    public function onAfterRender(): void
    {
        $app = $this->getApplication();
        // Ni en el panel, ni donde se entra a la cuenta, ni mientras se edita.
        if (!$app->isClient('site') || $app->getDocument()?->getType() !== 'html'
            || $app->getInput()->getCmd('option') === 'com_users'
            || $app->getInput()->getCmd('layout') === 'edit' || $app->getInput()->getCmd('tmpl') === 'component') {
            return;
        }
        $host = JPATH_ADMINISTRATOR . '/components/com_tempora/src/JoomlaHost.php';
        if (!is_file($host)) {
            return;
        }
        try {
            require_once $host;
            // Antes que Kit: al cargarse, JoomlaHost trae el motor.
            $host = new JoomlaHost($app);
            Kit::start($host);
            if (Kit::isPreview()) {
                $app->allowCache(false);
            }
            $app->setBody(Kit::front((string) $app->getBody()));
        } catch (\Throwable) {
            // Un adorno nunca tumba la web.
        }
    }
}
