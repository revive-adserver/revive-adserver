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

use RV\Extension\Api\ApiDescription;
use RV\Extension\Api\ApiFieldsInterface;
use RV\Extension\Api\ApiFile;
use Symfony\Component\Validator\Constraints as Assert;

require_once LIB_PATH . '/Extension/bannerTypeHtml/bannerTypeHtml.php';

/**
 * A type of HTML banner with fields of all types, for the tests
 */
class Plugins_BannerTypeHtml_TestBannerTypes_FieldsHtml extends Plugins_BannerTypeHTML implements ApiFieldsInterface
{
    /** The values saved after the banner, by ID */
    public static array $aSaved = [];

    public function getApiFieldsClass(): string
    {
        return Plugins_BannerTypeHtml_TestBannerTypes_Fields::class;
    }

    public function readApiFields(array $aEntity): array
    {
        return unserialize($aEntity['parameters'] ?? '') ?: [];
    }

    public function validateApiFields(object $fields, array $aEntity): array
    {
        return $fields->count > $aEntity['width'] ? ['count' => 'More than the width'] : [];
    }

    public function prepareApiFields(object $fields, array &$aEntity): void
    {
        if ('no prepare' === $fields->title) {
            throw new RuntimeException('Not prepared');
        }
        if (isset($fields->video->content)) {
            $aEntity['htmltemplate'] = md5($fields->video->content);
        }
        $aEntity['parameters'] = serialize(['video' => $fields->video ? ['filename' => $fields->video->filename] : null] + get_object_vars($fields));
    }

    public function saveApiFields(int $id, object $fields): void
    {
        if ('no save' === $fields->title) {
            throw new RuntimeException('Not saved');
        }
        self::$aSaved[$id] = $fields;
    }
}

/**
 * The fields of the type above
 */
class Plugins_BannerTypeHtml_TestBannerTypes_Fields
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 20, countUnit: Assert\Length::COUNT_BYTES)]
    #[ApiDescription('The title')]
    public ?string $title = null;

    #[Assert\Choice(choices: ['red', 'green'])]
    public ?string $colour = 'red';

    public ?int $count = null;

    public ?bool $loop = null;

    public ?ApiFile $video = null;
}
