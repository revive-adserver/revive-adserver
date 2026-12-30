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

require_once './init.php';

/**
 * The menu of the developer toolbox: collapsible sections of links, which open
 * in the right frame.
 */
class Menu
{
    public static function build(): string
    {
        $aItems[] = [
            'title' => 'Plugins',
            'action' => 'about&item=plugins',
            'children' => [
                0 => [
                    'title' => 'New Plugin',
                    'action' => 'create_plugin',
                ],
            ],
        ];
        $aItems[] = [
            'title' => 'Schemas',
            'action' => 'about&item=schema',
            'children' => [
                0 => [
                    'title' => 'Schema Editor',
                    'action' => 'schema_editor',
                ],
                1 => [
                    'title' => 'Changeset Archives',
                    'action' => 'schema_changesets',
                ],
            ],
        ];
        $aItems[] = [
            'title' => 'Core Schema Utilities',
            'action' => 'about&item=core_utils',
            'children' => [
                0 => [
                    'title' => 'Integrity Check',
                    'action' => 'schema_integ',
                ],
                1 => [
                    'title' => 'Dump Data',
                    'action' => 'schema_datadump',
                ],
                2 => [
                    'title' => 'Load Data',
                    'action' => 'schema_dataload',
                ],
            ],
        ];
        $aItems[] = [
            'title' => 'Schema Analysis',
            'action' => 'schema_analysis',
        ];
        // Generate DataObjects
        $aDataObjects[] = [
            'title' => 'Revive Adserver Core',
            'action' => 'generate_dataobjects',
        ];
        $plugins = $GLOBALS['_MAX']['CONF']['pluginPaths']['packages'];
        foreach ($GLOBALS['_MAX']['CONF']['pluginGroupComponents'] as $name => $enabled) {
            $schema = strtolower($name);
            $aDataObjects[] = [
                'title' => $name,
                'action' => "generate_dataobjects&schema={$plugins}{$name}/etc/tables_{$name}.xml&dbopath={$plugins}{$name}/etc/DataObjects",
            ];
        }
        $aItems[] = [
            'title' => 'Generate DataObjects',
            'action' => 'about&item=dataobjects',
            'children' => $aDataObjects,

        ];

        // Upgrade Packages
        $aPackages[] = [
            'title' => 'New Core Upgrade Package',
            'action' => 'upgrade_package&name=OpenXCore',
        ];
        foreach ($GLOBALS['_MAX']['CONF']['pluginGroupComponents'] as $name => $enabled) {
            $aPackages[] = [
                'title' => $name,
                'action' => 'upgrade_package&name=' . $name,
            ];
        }
        $aItems[] = [
            'title' => 'Upgrade Packages',
            'action' => 'about&item=upgrade_packages',
            'children' => $aPackages,

        ];


        // Upgrade Packages Array
        $aUpgrades[] = [
            'title' => 'Revive Adserver Core',
            'action' => 'upgrade_array&read=/etc/changes&write=/etc/changes/openads_upgrade_array.txt',
        ];
        foreach ($GLOBALS['_MAX']['CONF']['pluginGroupComponents'] as $name => $enabled) {
            $aUpgrades[] = [
                'title' => $name,
                'action' => "upgrade_array&read={$plugins}{$name}/etc/changes&write={$plugins}{$name}/etc/changes/{$name}_upgrade_array.txt",
            ];
        }
        $aItems[] = [
            'title' => 'Upgrade Packages Array',
            'action' => 'about&item=upgrade_array',
            'children' => $aUpgrades,

        ];

        $sections = '';
        foreach ($aItems as $aItem) {
            $sections .= self::section($aItem);
        }
        $title = self::link('Revive Adserver Developer Toolbox', 'index');

        return <<<HTML
            <!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="utf-8">
                <title>Revive Adserver Developer Toolbox</title>
                <link rel="stylesheet" href="assets/css/menu.css">
            </head>
            <body>
                <nav>
                    <h1>{$title}</h1>
                    {$sections}
                </nav>
            </body>
            </html>

            HTML;
    }

    /**
     * @param array{title: string, action: string, children?: list<array{title: string, action: string}>} $aItem
     */
    private static function section(array $aItem): string
    {
        $link = self::link($aItem['title'], $aItem['action']);
        if (empty($aItem['children'])) {
            return "<p>{$link}</p>";
        }

        $children = '';
        foreach ($aItem['children'] as $aChild) {
            $children .= '<li>' . self::link($aChild['title'], $aChild['action']) . '</li>';
        }

        return "<details><summary>{$link}</summary><ul>{$children}</ul></details>";
    }

    private static function link(string $title, string $action): string
    {
        return sprintf(
            '<a href="%s" target="right">%s</a>',
            htmlspecialchars("action.php?action={$action}"),
            htmlspecialchars($title),
        );
    }
}

echo Menu::build();
