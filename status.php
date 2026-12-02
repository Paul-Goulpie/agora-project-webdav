<?php
/**
 * Minimal Nextcloud status.php: Nextcloud clients query it to recognise
 * the server before using remote.php.
 */
header('Content-Type: application/json');
echo json_encode([
    'installed' => true,
    'maintenance' => false,
    'needsDbUpgrade' => false,
    'version' => '28.0.0.0',
    'versionstring' => '28.0.0',
    'edition' => '',
    'productname' => 'Agora-Project WebDAV',
    'extendedSupport' => false,
]);
