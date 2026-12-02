<?php
use Sabre\DAV;
use Sabre\DAV\PropFind;
use Sabre\DAV\INode;

/**
 * Properties of Nextcloud / ownCloud servers used by their sync clients:
 *   oc:fileid       stable numeric id (distinct for files, folders, spaces)
 *   oc:id           same, as a string
 *   oc:permissions  "G" (readable) on files, "G" on folders: read only
 *   oc:size         file size; for folders the size of the whole subtree
 *   d:displayname, and for folders d:getcontenttype (httpd/unix-directory)
 *   and d:getlastmodified (newest content when Agora has no date)
 * ETags themselves come from the nodes (getETag()).
 */
class NextcloudPlugin extends DAV\ServerPlugin
{
    const NS_OWNCLOUD = 'http://owncloud.org/ns';
    const NS_NEXTCLOUD = 'http://nextcloud.org/ns';

    function initialize(DAV\Server $server)
    {
        $server->xml->namespaceMap[self::NS_OWNCLOUD] = 'oc';
        $server->xml->namespaceMap[self::NS_NEXTCLOUD] = 'nc';
        $server->on('propFind', [$this, 'propFind']);
    }

    /**
     * Numeric ids: files 4n, folders 4n+1, spaces 4n+2, the root 3.
     */
    static function fileId(INode $node)
    {
        if ($node instanceof FileAgoraProject)
            return 4 * (int) $node->getIdFile();
        if ($node instanceof RootDirectoryAgoraProject)
            return 3;
        if ($node instanceof DirectoryAgoraProject) {
            if ($node->getParent() instanceof RootDirectoryAgoraProject)
                return 4 * (int) $node->getSpaceId() + 2;
            return 4 * (int) $node->getIdPath() + 1;
        }
        return NULL;
    }

    function propFind(PropFind $propFind, INode $node)
    {
        $propFind->handle('{' . self::NS_OWNCLOUD . '}fileid', function () use ($node) {
            return self::fileId($node);
        });
        $propFind->handle('{' . self::NS_OWNCLOUD . '}id', function () use ($node) {
            $id = self::fileId($node);
            return $id === NULL ? NULL : sprintf('%08d', $id);
        });
        $propFind->handle('{' . self::NS_OWNCLOUD . '}permissions', function () {
            return 'G';
        });
        $propFind->handle('{DAV:}getetag', function () use ($node) {
            return method_exists($node, 'getETag') ? $node->getETag() : NULL;
        });
        $propFind->handle('{DAV:}displayname', function () use ($node) {
            return ($node instanceof RootDirectoryAgoraProject) ? NULL : $node->getName();
        });
        if ($node instanceof DAV\IFile) {
            $propFind->handle('{' . self::NS_OWNCLOUD . '}size', function () use ($node) {
                return $node->getSize();
            });
        } elseif ($node instanceof DirectoryAgoraProject) {
            // As Nextcloud: folders have a size (whole subtree) and a type.
            $propFind->handle('{' . self::NS_OWNCLOUD . '}size', function () use ($node) {
                return $node->getTreeSize();
            });
            $propFind->handle('{DAV:}getcontenttype', function () {
                return 'httpd/unix-directory';
            });
            $propFind->handle('{DAV:}getlastmodified', function () use ($node) {
                return new DAV\Xml\Property\GetLastModified($node->getLastModified());
            });
        }
    }

    function getPluginName()
    {
        return 'nextcloud';
    }
}
