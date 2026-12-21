<?php

/**
 * @package  Tempora
 * @license  GPL-2.0-or-later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\Database\DatabaseInterface;

/** Al instalar, enciende el plugin que lleva Tempora a la web: sin él no se vería nada. En las actualizaciones no se toca. */
class pkg_temporaInstallerScript
{
    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        if (PHP_VERSION_ID < 80100) {
            Factory::getApplication()->enqueueMessage('Tempora needs PHP 8.1 or later.', 'error');

            return false;
        }

        return true;
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        if ($type === 'install') {
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $db->setQuery(
                $db->getQuery(true)
                    ->update($db->quoteName('#__extensions'))
                    ->set($db->quoteName('enabled') . ' = 1')
                    ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                    ->where($db->quoteName('folder') . ' = ' . $db->quote('system'))
                    ->where($db->quoteName('element') . ' = ' . $db->quote('tempora'))
            )->execute();
        }

        return true;
    }
}
