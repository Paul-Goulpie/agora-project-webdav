<?php
use Sabre\DAV;
use Sabre\DAV\Exception;

require_once 'NameSanitizer.php';
// MIME types: Guzzle's table shipped with Agora, when present.
if (is_file('../app/misc/google-api-php-client/vendor/guzzlehttp/psr7/src/MimeType.php'))
    require_once '../app/misc/google-api-php-client/vendor/guzzlehttp/psr7/src/MimeType.php';

class FileAgoraProject extends DAV\File
{

    private $strName;

    private $idFile;

    private $pdo;

    private $size;

    private $nom_reel;

    private $lastModified;

    private $directoryAgoraProjectParent;

    private $davName;

    function __construct($idFile, $strName, $nom_reel, $lastModified, $pdo, $directoryAgoraProjectParent = NULL)
    {
        $this->strName = $strName;
        $this->idFile = $idFile;
        $this->pdo = $pdo;
        $this->nom_reel = $nom_reel;
        $this->lastModified = $lastModified;
        $this->directoryAgoraProjectParent = $directoryAgoraProjectParent;
        $this->davName = sanitizeDavName($strName);
        $this->size = filesize($this->generateRealPath());
    }

    function getName()
    {
        return $this->davName;
    }

    /**
     * Override the exposed WebDAV name (used to resolve sibling name collisions).
     * Not named setName() on purpose: that method is used by WebDAV MOVE/rename.
     */
    function setDavName($davName)
    {
        $this->davName = $davName;
    }

    function getIdFile()
    {
        return $this->idFile;
    }

    /**
     * Changes with the file's content: Agora stores each new version under
     * a new real name, and the size and date are checked as well.
     */
    function getETag()
    {
        return '"' . md5($this->idFile . "\0" . $this->nom_reel . "\0" . $this->size . "\0" . $this->lastModified) . '"';
    }

    function getSize()
    {
        return $this->size;
    }

    function getLastModified()
    {
        return $this->lastModified;
    }

    function getContentType()
    {
        if (class_exists('GuzzleHttp\\Psr7\\MimeType'))
            return GuzzleHttp\Psr7\MimeType::fromFilename($this->nom_reel);
        return null;
    }

    function findNextParent($directoryAgoraProjectFind)
    {
        $result = $this->directoryAgoraProjectParent;

        while ($result != NULL && $result->getParent() != $directoryAgoraProjectFind)
            $result = $result->getParent();

        return $result;
    }

    function generateRealPath()
    {
        $result = "../DATAS/modFile";

        $currentParent = $this->findNextParent(NULL);

        do {
            $currentParent = $this->findNextParent($currentParent);
            if (!($currentParent->getParent() instanceof RootDirectoryAgoraProject))
                $result = $result . '/' . $currentParent->getIdPath();
        } while ($currentParent != $this->directoryAgoraProjectParent);

        $result = $result . '/' . $this->nom_reel;

        return $result;
    }

    function get()
    {
        $result = NULL;
        $realPath = $this->generateRealPath();        

        if (file_exists($realPath))
            $result = fopen($realPath, 'r');
        else
            throw new Exception\Forbidden('Permission denied to read this file');

        return $result;
    }
}