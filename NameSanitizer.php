<?php

/**
 * Convert an Agora-Project display name into a name that is valid
 * as a single WebDAV path segment and on common client file systems.
 *
 * Agora-Project allows characters such as '/' in file and folder names.
 * SabreDAV decodes the request URI before splitting it on '/', so such a
 * name would be interpreted as nested collections and could never be
 * resolved. Only the exposed WebDAV name is changed: the real file is
 * located by its id, never by its name.
 */
function sanitizeDavName($name)
{
    // Agora-Project stores HTML-encoded names
    $name = html_entity_decode((string) $name, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    // '/' is the path separator; the others are forbidden on Windows clients
    $name = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '_', $name);

    // Strip control characters
    $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name);

    // Windows does not allow leading/trailing spaces or trailing dots
    $name = rtrim(trim($name), '.');

    return ($name === '' || $name === null) ? '_' : $name;
}

/**
 * Make WebDAV names unique among siblings (case-insensitive, as Windows
 * and macOS clients are). Colliding names receive a " (n)" suffix, inserted
 * before the extension for files.
 *
 * @param array $children nodes exposing getName() and setDavName()
 */
function deduplicateDavNames(array $children)
{
    $used = [];

    foreach ($children as $child) {
        $name = $child->getName();
        $key = mb_strtolower($name, 'UTF-8');

        if (isset($used[$key])) {
            $base = $name;
            $extension = '';
            $dotPosition = mb_strrpos($name, '.', 0, 'UTF-8');
            if ($child instanceof Sabre\DAV\IFile && $dotPosition !== false && $dotPosition > 0) {
                $base = mb_substr($name, 0, $dotPosition, 'UTF-8');
                $extension = mb_substr($name, $dotPosition, null, 'UTF-8');
            }

            $index = 2;
            do {
                $name = $base . ' (' . $index++ . ')' . $extension;
                $key = mb_strtolower($name, 'UTF-8');
            } while (isset($used[$key]));

            $child->setDavName($name);
        }

        $used[$key] = true;
    }

    return $children;
}
