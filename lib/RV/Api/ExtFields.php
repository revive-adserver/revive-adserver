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

use RV\Extension\Api\ApiDescription;
use RV\Extension\Api\ApiFieldsInterface;
use RV\Extension\Api\ApiFile;
use Symfony\Component\PropertyInfo\Extractor\ReflectionExtractor;
use Symfony\Component\Serializer\Exception\ExtraAttributesException;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Mapping\Factory\ClassMetadataFactory;
use Symfony\Component\Serializer\Mapping\Loader\AttributeLoader;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\Choice;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * The "extFields" of the zones and banners of the API, which are the fields of the plugin their
 * type belongs to
 */
final readonly class ExtFields
{
    private function __construct(
        private ApiFieldsInterface $oType,
        private object $fields,
    ) {
    }

    /**
     * Validates the fields of a zone or banner that is going to be saved
     *
     * @param object|null          $oType      The component of its type, null if there isn't one
     * @param mixed                $extFields  What was sent
     * @param array<string, mixed> $aEntity    The row that is going to be saved
     * @param bool                 $isSameType Whether the entity is there already, with the same type
     *
     * @return self|null Null when there is nothing to save
     *
     * @throws \RuntimeException When the fields are not valid
     */
    public static function create(?object $oType, mixed $extFields, array $aEntity, bool $isSameType): ?self
    {
        $extFields ??= [];
        if (!is_array($extFields)) {
            throw new \RuntimeException("Field 'extFields' is not a structure");
        }

        if (!self::isSupported($oType)) {
            if ([] !== $extFields) {
                throw new \RuntimeException("Field 'extFields' can't be used, as the type has no fields or its plugin is not enabled");
            }

            return null;
        }

        // What doesn't change is not checked, so that the rest can always be saved
        if ($isSameType && [] === $extFields) {
            return null;
        }

        $class = $oType->getApiFieldsClass();
        $current = self::denormalize($isSameType ? self::read($oType, $aEntity) ?? [] : [], new $class());
        $fields = self::denormalize(self::parse($extFields, $class), clone $current);

        // The content can be missing when a file is read and sent back: the current one is kept
        foreach (get_object_vars($fields) as $name => $value) {
            if ($value instanceof ApiFile && null === $value->content) {
                if ($value->filename !== $current->$name?->filename) {
                    throw new \RuntimeException(self::getTypeError($class, $name));
                }
                $fields->$name = $current->$name;
            }
        }

        foreach (self::getValidator()->validate($fields) as $oViolation) {
            $name = $oViolation->getPropertyPath();
            $value = $fields->$name ?? null;
            $oConstraint = $oViolation->getConstraint();
            // Empty strings unset a value, and the current one might not be an option anymore
            if (($oConstraint instanceof Choice || $oConstraint instanceof Length)
                && ('' === $value || ($isSameType && $value === $current->$name))) {
                continue;
            }

            throw new \RuntimeException(self::getError($oViolation, $class));
        }

        foreach ($oType->validateApiFields($fields, $aEntity) as $name => $error) {
            throw new \RuntimeException("Field '{$name}' in 'extFields' is not valid: {$error}");
        }

        return new self($oType, $fields);
    }

    /**
     * Whether a type can be set through the API
     *
     * @phpstan-assert-if-true ApiFieldsInterface $oType
     */
    public static function isSupported(?object $oType): bool
    {
        return $oType instanceof ApiFieldsInterface && ($oType->enabled ?? false);
    }

    /**
     * The current values of the fields that are set
     *
     * @param array<string, mixed> $aEntity
     *
     * @return array<string, mixed>|null Null when there are none
     */
    public static function read(?object $oType, array $aEntity): ?array
    {
        if (!self::isSupported($oType)) {
            return null;
        }

        $aProperties = self::getProperties($oType->getApiFieldsClass());
        $aCurrent = [] === $aProperties ? [] : $oType->readApiFields($aEntity);
        $aValues = [];
        foreach ($aProperties as $name => $oProperty) {
            $value = $aCurrent[$name] ?? null;
            if (null !== $value && '' !== $value) {
                $aValues[$name] = match (self::getType($oProperty)) {
                    'string' => (string) $value,
                    'integer' => (int) $value,
                    'boolean' => (bool) $value,
                    'file' => ['filename' => (string) $value['filename']],
                };
            }
        }

        return $aValues ?: null;
    }

    /**
     * The fields of a type, for the clients
     *
     * @return list<array<string, mixed>>
     */
    public static function describe(ApiFieldsInterface $oType): array
    {
        $class = $oType->getApiFieldsClass();
        $aFields = [];
        foreach (self::getProperties($class) as $name => $oProperty) {
            $aConstraints = self::getConstraints($class, $name);
            $oDescription = ($oProperty->getAttributes(ApiDescription::class)[0] ?? null)?->newInstance();
            $aFields[] = array_filter([
                'name' => $name,
                'type' => self::getType($oProperty),
                'required' => isset($aConstraints[NotBlank::class]) || isset($aConstraints[NotNull::class]),
                'options' => isset($aConstraints[Choice::class]) ? self::getOptions($aConstraints[Choice::class], $class) : null,
                'maxLength' => $aConstraints[Length::class]->max ?? null,
                'default' => $oProperty->getDefaultValue(),
                'description' => $oDescription?->description,
            ], static fn (mixed $value): bool => null !== $value && '' !== $value);
        }

        return $aFields;
    }

    /**
     * @param array<string, mixed> $aEntity The row that is going to be saved
     *
     * @return array<string, mixed> What the plugin changed in it
     */
    public function prepare(array $aEntity): array
    {
        $aPrepared = $aEntity;
        $this->oType->prepareApiFields($this->fields, $aPrepared);

        return array_filter(
            $aPrepared,
            static fn (mixed $value, string $column): bool => !array_key_exists($column, $aEntity) || $aEntity[$column] !== $value,
            ARRAY_FILTER_USE_BOTH,
        );
    }

    public function save(int $id): void
    {
        $this->oType->saveApiFields($id, $this->fields);
    }

    /**
     * XML-RPC structures have their numbers and booleans as strings. An empty string unsets a
     * value. What can't be converted is left as it is, for the serializer to refuse
     *
     * @param array<string, mixed> $extFields
     *
     * @return array<string, mixed>
     */
    private static function parse(array $extFields, string $class): array
    {
        $aProperties = self::getProperties($class);
        foreach ($extFields as $name => $value) {
            if (!isset($aProperties[$name])) {
                continue;
            }
            if (null === $value) {
                // The same as not sending it
                unset($extFields[$name]);
                continue;
            }
            $extFields[$name] = match (self::getType($aProperties[$name])) {
                'string' => $value,
                'integer' => match (true) {
                    '' === $value => null,
                    is_string($value) => filter_var($value, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE) ?? $value,
                    default => $value,
                },
                'boolean' => match ($value) {
                    '' => null,
                    1, '1' => true,
                    0, '0' => false,
                    default => $value,
                },
                'file' => '' === $value ? null : $value,
            };
        }

        return $extFields;
    }

    /**
     * @template T of object
     *
     * @param array<string, mixed> $aValues
     * @param T                    $fields
     *
     * @return T The same object, with the values
     *
     * @throws \RuntimeException When there are unknown fields or their type is wrong
     */
    private static function denormalize(array $aValues, object $fields): object
    {
        static $oSerializer = null;
        $oSerializer ??= new Serializer([
            new ApiFileDenormalizer(),
            new ObjectNormalizer(new ClassMetadataFactory(new AttributeLoader()), propertyTypeExtractor: new ReflectionExtractor()),
        ]);

        try {
            return $oSerializer->denormalize($aValues, $fields::class, null, [
                ObjectNormalizer::OBJECT_TO_POPULATE => $fields,
                ObjectNormalizer::ALLOW_EXTRA_ATTRIBUTES => false,
            ]);
        } catch (ExtraAttributesException $e) {
            throw new \RuntimeException("Field 'extFields' has an unknown field: {$e->getExtraAttributes()[0]}", 0, $e);
        } catch (NotNormalizableValueException $e) {
            throw new \RuntimeException(self::getTypeError($fields::class, (string) $e->getPath()), 0, $e);
        }
    }

    private static function getValidator(): ValidatorInterface
    {
        static $oValidator = null;

        return $oValidator ??= Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
    }

    private static function getError(ConstraintViolationInterface $oViolation, string $class): string
    {
        $name = $oViolation->getPropertyPath();
        $oConstraint = $oViolation->getConstraint();

        return match (true) {
            '' === $name => "Field 'extFields' is not valid: {$oViolation->getMessage()}",
            $oConstraint instanceof NotBlank,
            $oConstraint instanceof NotNull => "Field '{$name}' in 'extFields' is required",
            $oConstraint instanceof Length && Length::TOO_LONG_ERROR === $oViolation->getCode() => "Exceed Maximum length of field '{$name}' in 'extFields'",
            $oConstraint instanceof Choice => "Field '{$name}' in 'extFields' must be one of the enum: " . implode(', ', self::getOptions($oConstraint, $class)),
            default => "Field '{$name}' in 'extFields' is not valid: {$oViolation->getMessage()}",
        };
    }

    private static function getTypeError(string $class, string $name): string
    {
        $type = self::getType(self::getProperties($class)[$name]);

        return "Field '{$name}' in 'extFields' is not " . ('file' === $type ? 'a file, with its filename and content' : $type);
    }

    /**
     * @return array<string, \ReflectionProperty> By name
     */
    private static function getProperties(string $class): array
    {
        $aProperties = [];
        foreach ((new \ReflectionClass($class))->getProperties(\ReflectionProperty::IS_PUBLIC) as $oProperty) {
            if (!$oProperty->isStatic()) {
                $aProperties[$oProperty->name] = $oProperty;
            }
        }

        return $aProperties;
    }

    /**
     * @throws \LogicException When the class of the plugin is wrong
     */
    private static function getType(\ReflectionProperty $oProperty): string
    {
        $oType = $oProperty->getType();

        return match ($oType instanceof \ReflectionNamedType && $oType->allowsNull() ? $oType->getName() : null) {
            'string' => 'string',
            'int' => 'integer',
            'bool' => 'boolean',
            ApiFile::class => 'file',
            default => throw new \LogicException("The type of {$oProperty->class}::\${$oProperty->name} must be ?string, ?int, ?bool or ?ApiFile"),
        };
    }

    /**
     * @return array<class-string<Constraint>, Constraint> By class
     */
    private static function getConstraints(string $class, string $name): array
    {
        $aConstraints = [];
        foreach (self::getValidator()->getMetadataFor($class)->getPropertyMetadata($name) as $oMetadata) {
            foreach ($oMetadata->getConstraints() as $oConstraint) {
                $aConstraints[$oConstraint::class] = $oConstraint;
            }
        }

        return $aConstraints;
    }

    /**
     * @return list<string|int>
     */
    private static function getOptions(Choice $oChoice, string $class): array
    {
        if (null === $oChoice->callback) {
            return $oChoice->choices ?? [];
        }

        // As the validator does
        $callback = [new $class(), $oChoice->callback];

        return is_callable($callback) ? $callback() : ($oChoice->callback)();
    }
}
