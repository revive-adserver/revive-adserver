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

namespace RV\Parser\Html5;

use RV\Parser\Html5ParserInterface;

class AdobeAnimateParser implements Html5ParserInterface
{
    public function parseSize($html)
    {
        if (stripos($html, 'Adobe_Animate_CC') === false) {
            return null;
        }

        $document = new \DOMDocument();
        $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $canvas = $xpath->query('//canvas[@id="canvas" and @width and @height]'
            . '[//head/meta[@name="authoring-tool" and @content="Adobe_Animate_CC"]]')->item(0);
        if (!$canvas instanceof \DOMElement) {
            return null;
        }

        $width = $canvas->getAttribute('width');
        $height = $canvas->getAttribute('height');
        if (!ctype_digit($width) || !ctype_digit($height) || (int) $width < 1 || (int) $height < 1) {
            return null;
        }

        return [(int) $width, (int) $height];
    }
}
