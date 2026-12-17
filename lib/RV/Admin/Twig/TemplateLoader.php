<?php

/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+
*/

namespace RV\Admin\Twig;

use Twig\Loader\FilesystemLoader;

/**
 * The filesystem loader, with templates compiled again whenever their file is
 * replaced.
 *
 * Twig's auto_reload only recompiles a template that is newer than its compiled
 * copy, but replaced templates can be older: plugin packages and release
 * archives are extracted with the dates of their files. The modification time
 * and size of the file are part of the cache key instead, so a replaced template
 * gets a compiled copy of its own, whatever its date.
 */
final class TemplateLoader extends FilesystemLoader
{
    public function getCacheKey(string $name): string
    {
        $key = parent::getCacheKey($name);
        $path = $this->findTemplate($name, false);

        if (null === $path) {
            return $key;
        }

        return $key . ':' . filemtime($path) . ':' . filesize($path);
    }
}
