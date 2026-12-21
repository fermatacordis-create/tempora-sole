<?php

/**
 * @package  Tempora
 * @license  GPL-2.0-or-later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\Database\DatabaseInterface;

class com_temporaInstallerScript
{
    /** La agenda se conserva por si se vuelve, salvo que en Ajustes se haya marcado borrarla. */
    public function uninstall(InstallerAdapter $adapter): bool
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        try {
            $settings = $db->setQuery('SELECT ' . $db->quoteName('value') . ' FROM ' . $db->quoteName('#__tempora_store') . ' WHERE ' . $db->quoteName('name') . ' = ' . $db->quote('tempora_settings'))->loadResult();
            if (!empty(json_decode((string) $settings, true)['wipe'])) {
                $db->dropTable('#__tempora_store');
            }
        } catch (\Throwable) {
            // Sin tabla no hay nada que borrar.
        }

        return true;
    }
}
