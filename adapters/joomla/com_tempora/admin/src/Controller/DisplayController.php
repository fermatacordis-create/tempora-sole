<?php

/**
 * @package  Tempora
 * @license  GPL-2.0-or-later
 */

namespace NotoriusVision\Component\Tempora\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Toolbar\ToolbarHelper;
use NotoriusVision\Component\Tempora\Administrator\JoomlaHost;
use Tempora\Web\Denied;
use Tempora\Web\Kit;

/** Pantalla de Tempora. Joomla ya ha comprobado el permiso «core.manage». */
class DisplayController extends BaseController
{
    public function display($cachable = false, $urlparams = []): static
    {
        // Antes que Kit: al cargarse, JoomlaHost trae el motor.
        $host = new JoomlaHost($this->app);
        Kit::start($host, true);
        if ($this->input->getMethod() === 'POST') {
            try {
                $this->app->redirect(Kit::post(), 303);
            } catch (Denied $e) {
                throw new \Joomla\CMS\Access\Exception\NotAllowed(Text::_($e->getMessage() === 'token' ? 'JINVALID_TOKEN' : 'JERROR_ALERTNOAUTHOR'), 403, $e);
            }
        }
        ToolbarHelper::title('Tempora SOLΞ', 'clock');
        if ($this->app->getIdentity()->authorise('core.admin', 'com_tempora') && ComponentHelper::isEnabled('com_config')) {
            ToolbarHelper::preferences('com_tempora');
        }
        echo Kit::admin();

        return $this;
    }
}
