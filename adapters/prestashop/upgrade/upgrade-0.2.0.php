<?php
/**
 * 0.2.0: los descuentos. Quien viene de la 0.1.0 no tiene enganchados los avisos de precio.
 *
 * @author    Notorius Vision · OPNV Systems
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_0_2_0($module)
{
    return $module->registerHooks();
}
