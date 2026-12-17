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

use Twig\Environment;

/**
 * Builds the Twig environment used by the new admin UI templates.
 *
 * Templates live in lib/templates/twig. Each plugin's admin templates
 * folder (www/admin/plugins/{name}/templates) is available as the "@{name}"
 * namespace, e.g. '@videoReport/stats.html.twig'. Compiled templates are cached in
 * var/templates_compiled/twig, next to the compiled Smarty templates. Upgrades and
 * plugin packages replace template files in place, with any date: TemplateLoader
 * compiles them again all the same.
 */
final class EnvironmentFactory
{
    public const TEMPLATE_DIR = '/lib/templates/twig';
    public const CACHE_DIR = '/var/templates_compiled/twig';
    public const PLUGIN_DIR = '/www/admin/plugins';

    public static function create(): Environment
    {
        $loader = new TemplateLoader(MAX_PATH . self::TEMPLATE_DIR);
        foreach (glob(MAX_PATH . self::PLUGIN_DIR . '/*/templates', GLOB_ONLYDIR) ?: [] as $dir) {
            $loader->addPath($dir, basename(dirname($dir)));
        }

        $cacheDir = MAX_PATH . self::CACHE_DIR;
        if (!is_dir($cacheDir) && !@mkdir($cacheDir, 0o777, true) && !is_dir($cacheDir)) {
            $cacheDir = false;
        }

        $twig = new Environment($loader, [
            'cache' => is_string($cacheDir) && is_writable($cacheDir) ? $cacheDir : false,
            'auto_reload' => true,
            'autoescape' => 'html',
            'strict_variables' => false,
        ]);

        $twig->addExtension(new AdminExtension());

        return $twig;
    }
}
