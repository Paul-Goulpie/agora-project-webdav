<?php
/**
 * Builds the WebDAV server shared by the entry points:
 *   index.php   plain WebDAV:      /webdav/index.php/<space>/<folder>/...
 *   remote.php  Nextcloud layout:  /webdav/remote.php/dav/files/<login>/<space>/...
 *                                  /webdav/remote.php/webdav/<space>/...
 */
use Sabre\DAV;
use Sabre\DAV\Auth;

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/../DATAS/config.inc.php';
require_once __DIR__ . '/PDOAgoraProject.php';
require_once __DIR__ . '/DirectoryAgoraProject.php';
require_once __DIR__ . '/RootDirectoryAgoraProject.php';
require_once __DIR__ . '/NextcloudPlugin.php';

function createAgoraDavServer($baseUri)
{
    // db_host comes from Agora's config: "localhost" on a classic install,
    // the database container name ("db") with Docker. Without it PDO falls
    // back to the local socket and fails when the database runs elsewhere.
    $pdo = new \PDO('mysql:host='.db_host.';dbname='.db_name, db_login, db_password);
    $pdo->exec("set names utf8");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $authBackend = new PDOAgoraProject($pdo);
    $rootDirectory = new RootDirectoryAgoraProject(NULL, NULL, NULL, $pdo, $authBackend);

    $server = new DAV\Server($rootDirectory);
    $server->setBaseUri($baseUri);

    // The lock manager is reponsible for making sure users don't overwrite
    // each others changes.
    $lockBackend = new DAV\Locks\Backend\File(__DIR__ . '/data/locks');
    $server->addPlugin(new DAV\Locks\Plugin($lockBackend));

    $server->addPlugin(new Auth\Plugin($authBackend, 'SabreDAV'));

    // Nextcloud / ownCloud properties (oc:fileid, oc:permissions, oc:size)
    $server->addPlugin(new NextcloudPlugin());

    return $server;
}
