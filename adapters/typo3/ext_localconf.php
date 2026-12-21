<?php

defined('TYPO3') or die();

// Sin esto, TYPO3 responde 404 al enlace firmado para ver una campaña antes de su fecha.
array_push($GLOBALS['TYPO3_CONF_VARS']['FE']['cacheHash']['excludedParameters'], 'tempora_preview', 'tempora_key');
