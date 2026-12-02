<?php
/**
 * Nextcloud-compatible entry point, for clients that only know Nextcloud
 * (e.g. MobileSheets): given the server address, they build
 *   <server>/remote.php/dav/files/<login>/   (current layout)
 *   <server>/remote.php/webdav/              (legacy ownCloud layout)
 * Both expose the same tree as index.php. The <login> segment is not
 * trusted: the tree is always the one of the authenticated account, and a
 * request for another account's files is refused.
 *
 * <server> is the "webdav" directory of Agora, or Agora's root when the web
 * server maps /remote.php to this file (see README).
 */
require_once __DIR__ . '/Server.php';

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$pos = strpos($uri, 'remote.php');
$script = ($pos === false) ? $_SERVER['SCRIPT_NAME'] : substr($uri, 0, $pos + strlen('remote.php'));
$rest = ($pos === false) ? '' : substr($uri, $pos + strlen('remote.php'));

$pathUser = NULL;
if (preg_match('#^/dav/files/([^/]+)#', $rest, $m)) {
    $baseUri = $script . $m[0];
    $pathUser = rawurldecode($m[1]);
} elseif (preg_match('#^/webdav(?=/|$)#', $rest, $m)) {
    $baseUri = $script . $m[0];
} else {
    http_response_code(404);
    header('Content-Type: text/plain');
    echo "Use remote.php/dav/files/<login>/ or remote.php/webdav/\n";
    exit;
}

$server = createAgoraDavServer($baseUri . '/');

if ($pathUser !== NULL) {
    // Once authenticated, the login in the URL must be the account's own.
    $server->on('beforeMethod:*', function () use ($server, $pathUser) {
        $auth = $server->getPlugin('auth');
        $principal = $auth ? $auth->getCurrentPrincipal() : NULL;
        if ($principal !== NULL && strcasecmp(basename($principal), $pathUser) !== 0)
            throw new Sabre\DAV\Exception\NotFound('No such user');
    }, 20);
}

$server->exec();
