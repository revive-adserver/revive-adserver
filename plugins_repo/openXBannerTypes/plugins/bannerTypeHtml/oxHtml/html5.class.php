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

use RV\Extension\Api\ApiFieldsInterface;
use RV\Extension\Api\ApiFieldsTrait;
use RV_Plugins\openXBannerTypes\Html5Fields;

require_once RV_PATH . '/lib/RV.php';

require_once MAX_PATH . '/lib/OA.php';
require_once LIB_PATH . '/Extension/bannerTypeHtml/bannerTypeHtml.php';
require_once MAX_PATH . '/lib/max/Plugin/Common.php';
require_once MAX_PATH . '/lib/max/Plugin/Translation.php';

/**
 *
 * @package    OpenXPlugin
 * @subpackage Plugins_BannerTypes
 *
 * @implements ApiFieldsInterface<Html5Fields>
 */
class Plugins_BannerTypeHTML_oxHtml_html5 extends Plugins_BannerTypeHTML implements ApiFieldsInterface
{
    use ApiFieldsTrait;

    /**
     * @var \RV\Manager\Html5ZipManager
     */
    private $manager;

    /**
     * The package sent through the API, deleted once closed
     *
     * @var resource|null
     */
    private $file;

    /**
     * Return type of plugin
     *
     * @return string A string describing the type of plugin.
     */
    public function getOptionDescription()
    {
        return $this->translate("HTML5 Banner (ZIP package)");
    }

    /**
     * @param HTML_QuickForm $form
     * @param array $row
     */
    public function buildForm(&$form, &$row)
    {
        if (!empty($row['parameters'])) {
            $parameters = unserialize($row['parameters']);
            if (is_array($parameters)) {
                $row += $parameters;
            }
        }

        $header = $form->createElement('header', 'header_html', $this->translate("Upload an HTML5 banner"));
        $header->setAttribute('icon', 'icon-banner-html5.gif');
        $form->addElement($header);

        addUploadGroup(
            $form,
            $row,
            [
                'uploadName' => 'html5zip',
                'radioName' => 'rhtml5zip',
                'imageName' => _getContentTypeIconImageName('html'),
                'fileName' => $row['html5_name'] ?? (!empty($row['filename']) ? $this->getOptionDescription() : ''),
                'fileSize' => isset($row['html5_size']) ? _getPrettySize($row['html5_size']) : '',
                'newLabel' => $GLOBALS['strNewBannerFile'],
                'updateLabel' => $GLOBALS['strUploadOrKeep'],
            ],
        );

        $form->addElement('header', 'header_b_links', "Banner link");
        $form->addElement('text', 'url', $GLOBALS['strURL']);

        $form->addElement('header', 'header_b_display', 'Banner display');
        $sizeG['width'] = $form->createElement('text', 'width', $GLOBALS['strWidth'] . ":");
        $sizeG['width']->setSize(5);
        $sizeG['height'] = $form->createElement('text', 'height', $GLOBALS['strHeight'] . ":");
        $sizeG['height']->setSize(5);

        if (!empty($row['bannerid'])) {
            $sizeG['height']->setAttribute('onChange', 'oa_sizeChangeUpdateMessage("warning_change_banner_size");');
            $sizeG['width']->setAttribute('onChange', 'oa_sizeChangeUpdateMessage("warning_change_banner_size");');
        }
        $form->addGroup($sizeG, 'size', $GLOBALS['strSize'], "&nbsp;", false);

        $form->addElement('hidden', 'ext_bannertype', $this->getComponentIdentifier());

        // Validation rules
        $numericRule = [$GLOBALS['strNumericField'], 'numeric'];
        $form->addGroupRule('size', [
            'width' => [$numericRule],
            'height' => [$numericRule],
        ]);

        $form->addFormRule($this->checkNewUploadedFile(...));
    }

    /**
     * Quickform form validation rule.
     *
     * @param array $aFields
     *
     * @return array|bool
     */
    public function checkNewUploadedFile($aFields)
    {
        if (!empty($_FILES['html5zip']) && !empty($_FILES['html5zip']['size']) && $aFields['rhtml5zip'] == 't') {
            return $this->openPackage($_FILES['html5zip']['tmp_name'], $aFields) ?: true;
        }

        return true;
    }

    /**
     * @return array<string, string> The errors by form field
     */
    private function openPackage(string $path, array $aFields): array
    {
        try {
            $this->manager = RV_getContainer()->get('html5.zip.manager');
            $this->manager->open($path);
        } catch (\Exception $e) {
            return ['html5zip_group' => $e->getMessage()];
        }

        [$width, $height] = $this->getUploadSize($aFields);
        if ($width < 1 || $height < 1) {
            return ['size' => $GLOBALS['strHtml5SizeRequired']];
        }

        return [];
    }

    public function preprocessForm($insert, $bannerid, &$aFields, &$aVariables)
    {
        if (null !== $this->manager) {
            $this->storePackage($_FILES['html5zip']['name'], $_FILES['html5zip']['size'], $aFields, $aVariables);
        }

        $this->setBannerDefaults($aVariables);

        return true;
    }

    public function getApiFieldsClass(): string
    {
        return Html5Fields::class;
    }

    public function readApiFields(array $aEntity): array
    {
        if (empty($aEntity['filename'])) {
            return [];
        }

        $aParameters = empty($aEntity['parameters']) ? null : unserialize($aEntity['parameters'], ['allowed_classes' => false]);

        return ['html5zip' => ['filename' => $aParameters['html5_name'] ?? $aEntity['filename']]];
    }

    public function validateApiFields(object $fields, array $aEntity): array
    {
        if (!isset($fields->html5zip->content)) {
            return [];
        }

        $this->file = tmpfile();
        if (!$this->file || strlen($fields->html5zip->content) !== fwrite($this->file, $fields->html5zip->content)) {
            return ['html5zip' => $GLOBALS['strErrorStoringFile']];
        }

        $aErrors = $this->openPackage(stream_get_meta_data($this->file)['uri'], $aEntity);

        return [] === $aErrors ? [] : ['html5zip' => reset($aErrors)];
    }

    public function prepareApiFields(object $fields, array &$aEntity): void
    {
        if (isset($fields->html5zip->content)) {
            try {
                $this->storePackage($fields->html5zip->filename, strlen($fields->html5zip->content), $aEntity, $aEntity);
            } catch (\Exception) {
                throw new RuntimeException($GLOBALS['strErrorStoringFile']);
            } finally {
                $this->file = null;
            }
        }

        $this->setBannerDefaults($aEntity);
    }

    /**
     * Stores the open package
     */
    private function storePackage(string $name, int $size, array $aFields, array &$aVariables): void
    {
        [$aVariables['width'], $aVariables['height']] = $this->getUploadSize($aFields);

        $aVariables['filename'] = $this->manager->copyToWebdir();

        $aVariables['parameters'] = serialize([
            'html5_name' => $name,
            'html5_size' => $size,
        ]);
    }

    private function setBannerDefaults(array &$aVariables): void
    {
        $aVariables['content_type'] = 'html';
        $aVariables['adserver'] = 'none';
        $aVariables['iframe_friendly'] = false;
    }

    private function getUploadSize($aFields): array
    {
        return [
            $this->manager->getWidth() ?: (int) ($aFields['width'] ?? 0),
            $this->manager->getHeight() ?: (int) ($aFields['height'] ?? 0),
        ];
    }
}
