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

/**
 * Defines type of link building
 */
define('OA_HELP_LINK_BUILD_USING_LINK', 1);
define('OA_HELP_LINK_BUILD_USING_ID', 2);
$GLOBALS['OA_HELP_LINK_BUILD_TYPE'] = OA_HELP_LINK_BUILD_USING_LINK;

/**
 * A class for generating context sensitive help links to the documentation.
 *
 * @package    OpenXAdmin
 */
class OA_Admin_Help
{
    /**
     * The pages of the documentation space: a help link starting with a page
     * id ("721009/Delivery+Options") links to that page directly
     */
    public const DOCS_PAGES_URL = 'https://revive-adserver.atlassian.net/wiki/spaces/DOCS/pages/';

    /**
     * Creates a link documentation help link for a given menu section. If
     * section has no help assigned or section is null link to main help is
     * returned.
     *
     * @param OA_Admin_Menu_Section $menuSection menu section to find help for
     * @return string url to documentation page
     */
    public static function getHelpLink($menuSection)
    {
        $relativeHelpPath = $menuSection != null ? $menuSection->getHelpLink() : "";

        // The link is not relative, we directly link to it
        if (str_contains($relativeHelpPath, '://')) {
            return $relativeHelpPath;
        }

        // A page of the documentation space, by id
        if (preg_match('#^\d+(/|$)#D', $relativeHelpPath)) {
            return self::DOCS_PAGES_URL . $relativeHelpPath;
        }

        if (str_starts_with($relativeHelpPath, 'DOCS/')) {
            return self::buildHelpLink('/display/' . $relativeHelpPath);
        }

        // Convert original help links to new Revive Adserver format
        if (str_contains($relativeHelpPath, 'settings')) {
            $relativeHelpPath = str_starts_with($relativeHelpPath, '/') ? '/admin' . $relativeHelpPath : '/admin/' . $relativeHelpPath;
        } elseif (!str_starts_with($relativeHelpPath, '/')) {
            $relativeHelpPath = '/user/' . $relativeHelpPath;
        } else {
            $relativeHelpPath = '/user' . $relativeHelpPath;
        }

        return self::buildHelpLink($relativeHelpPath);
    }


    /**
     * Creates a link documentation help link for a given relative path.
     *
     * @param String $relativeHelpPath help path appened after main doc path
     * @return string url to documentation page
     */
    private static function buildHelpLink($relativeHelpPath)
    {
        // if empty the main help URL
        if (empty($relativeHelpPath)) {
            // Send the user to the main page
            return PRODUCT_DOCSURL;
        }
        // Send the user to the correct page
        $prefix = "";
        if (!str_starts_with($relativeHelpPath, '/')) {
            $prefix = "/";
        }
        return PRODUCT_DOCSURL . $prefix . $relativeHelpPath;
    }
}
