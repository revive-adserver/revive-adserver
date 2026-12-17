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

require_once LIB_PATH . '/Extension/deliveryLimitations/DeliveryLimitationsCommaSeparatedData.php';
require_once MAX_PATH . '/lib/max/Plugin/Translation.php';
require_once __DIR__ . '/OsVersion.delivery.php';

use Sinergi\BrowserDetector\Os;

/**
 * A Client delivery limitation plugin, for filtering delivery of ads on the
 * basis of the viewer's browser.
 *
 * Works with:
 * A comma separated list of valid browser codes. See the phpSniff.class.php
 * file for details of the valid browser codes.
 *
 * Valid comparison operators:
 * =~, !~
 *
 * @package    OpenXPlugin
 * @subpackage DeliveryLimitations
 */
class Plugins_DeliveryLimitations_Client_OsVersion extends Plugins_DeliveryLimitations_CommaSeparatedData
{
    private static $aOSs = [
        Os::WINDOWS,
        Os::OSX,
        Os::LINUX,
        Os::ANDROID,
        Os::BLACKBERRY,
        Os::CHROME_OS,
        Os::IOS,
        Os::WINDOWS_PHONE,
    ];

    public function __construct()
    {
        parent::__construct();
        $this->nameEnglish = 'Client - Operating System Version';

        $aStringOp = MAX_limitationsGetAOperationsForString($this);

        $this->delimiter = '|';
        $this->aOperations = [
            'nn' => '',
            '==' => $aStringOp['=='],
            '!=' => $aStringOp['!='],
        ] + MAX_limitationsGetAOperationsForNumeric($this);
    }

    public function init($data)
    {
        parent::init($data);
        $this->aOperations['nn'] = $this->translate("is any version of");
        $this->setAValues(array_keys($this->res));
    }

    public function getTemplate(): ?string
    {
        return 'acl/data-fields.html.twig';
    }

    public function getTemplateVars(): array
    {
        return ['fields' => [
            ['label' => $this->translate('Operating System'), 'options' => self::$aOSs],
            ['label' => $this->translate('Version'), 'class' => 'w-32', 'hide_on' => 'nn'],
        ]];
    }

    public function _flattenData($data = null)
    {
        if (is_array($data)) {
            if (!isset($data[1])) {
                $data[1] = '';
            } else {
                $data[1] = strtolower($data[1]);
            }
        }

        return parent::_flattenData($data);
        ;
    }

    public function checkInputData($data)
    {
        $result = parent::checkInputData($data);

        if ($result === true) {
            if (is_array($data['data'])) {
                if (isset($data['data'][1]) && !is_numeric($data['data'][1])) {
                    if ($data['data'][0] != Os::WINDOWS) {
                        return sprintf(
                            '%s: %s',
                            $this->getName(),
                            $this->translate('Version should be a number'),
                        );
                    }
                    if (!isset($this->res[$data['data'][1]])) {
                        return sprintf(
                            '%s: %s',
                            $this->getName(),
                            $this->translate('Version is not valid'),
                        );
                    }
                }
            }
        }

        return $result;
    }
}
