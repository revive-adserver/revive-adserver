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

namespace RV\Api;

use RV\Extension\Api\ApiFile;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

/**
 * Makes the files of the API from structures with their "filename" and "content"
 */
final class ApiFileDenormalizer implements DenormalizerInterface
{
    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): ApiFile
    {
        $filename = is_array($data) ? $data['filename'] ?? '' : '';
        $content = is_array($data) ? $data['content'] ?? '' : '';
        if (!is_string($filename) || '' === $filename || !is_string($content)) {
            throw NotNormalizableValueException::createForUnexpectedDataType('Not a file', $data, ['array'], $context['deserialization_path'] ?? null);
        }

        return new ApiFile(basename($filename), '' === $content ? null : $content);
    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return ApiFile::class === $type;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [ApiFile::class => true];
    }
}
