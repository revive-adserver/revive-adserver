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

namespace RV\Tests\Unit\RV\Api;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use RV\Api\ExtFields;
use RV\Extension\Api\ApiDescription;
use RV\Extension\Api\ApiFieldsInterface;
use RV\Extension\Api\ApiFieldsTrait;
use RV\Extension\Api\ApiFile;
use RV\Tests\TestCase;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[Group('cor')]
class ExtFieldsTest extends TestCase
{
    public function testDefaults(): void
    {
        $this->assertSame(
            ['title' => 'foo', 'colour' => 'red', 'count' => null, 'loop' => null, 'file' => null],
            $this->getValues(['title' => 'foo']),
        );
    }

    public function testXmlRpcValues(): void
    {
        $file = ['filename' => 'foo.zip', 'content' => "\0"];
        $this->assertSame(
            ['title' => 'foo', 'colour' => 'green', 'count' => -3, 'loop' => false, 'file' => $file],
            $this->getValues(['title' => 'foo', 'colour' => 'green', 'count' => '-3', 'loop' => '0', 'file' => ['filename' => '../foo.zip'] + $file]),
        );
    }

    public function testCurrentValues(): void
    {
        $aCurrent = ['title' => 'foo', 'colour' => 'blue', 'count' => '5', 'loop' => '1', 'file' => ['filename' => 'foo.zip']];
        $aRead = ['count' => 5, 'loop' => true] + $aCurrent;

        $this->assertEquals($aRead, ExtFields::read($this->createType(), $aCurrent));

        // What was read can be sent back, even if it's not an option anymore
        $this->assertEquals($aRead, $this->getValues($aRead, $aCurrent));
        $this->assertEquals(['title' => 'bar'] + $aRead, $this->getValues(['title' => 'bar'], $aCurrent));

        // An empty string unsets the value
        $this->assertEquals(['count' => null, 'colour' => ''] + $aRead, $this->getValues(['count' => '', 'colour' => ''], $aCurrent));
    }

    public function testNothingToSave(): void
    {
        $this->assertNull(ExtFields::create(null, null, [], false));
        $this->assertNull(ExtFields::create(null, [], [], true));
        $this->assertNull(ExtFields::create($this->createType(), null, [], true));
        $this->assertNull(ExtFields::read(null, []));
        $this->assertNull(ExtFields::read($this->createType(), ['title' => '']));
    }

    public static function invalidProvider(): iterable
    {
        yield ["Field 'extFields' is not a structure", 'foo'];
        yield ["Field 'extFields' has an unknown field: foo", ['title' => 'foo', 'foo' => 'bar']];
        yield ["Field 'extFields' has an unknown field: 0", ['foo']];
        yield ["Field 'title' in 'extFields' is required", []];
        yield ["Field 'title' in 'extFields' is required", ['title' => '']];
        yield ["Field 'title' in 'extFields' is not string", ['title' => ['foo']]];
        yield ["Exceed Maximum length of field 'title' in 'extFields'", ['title' => 'foobar']];
        yield ["Field 'colour' in 'extFields' must be one of the enum: red, green", ['title' => 'foo', 'colour' => 'blue']];
        yield ["Exceed Maximum length of field 'title' in 'extFields'", ['title' => 'èèè']];
        yield ["Field 'count' in 'extFields' is not integer", ['title' => 'foo', 'count' => '1.5']];
        yield ["Field 'count' in 'extFields' is not integer", ['title' => 'foo', 'count' => '99999999999999999999']];
        yield ["Field 'count' in 'extFields' is not integer", ['title' => 'foo', 'count' => true]];
        yield ["Field 'title' in 'extFields' is not string", ['title' => 1]];
        yield ["Field 'loop' in 'extFields' is not boolean", ['title' => 'foo', 'loop' => 'true']];
        yield ["Field 'file' in 'extFields' is not a file, with its filename and content", ['title' => 'foo', 'file' => 'foo']];
        yield ["Field 'file' in 'extFields' is not a file, with its filename and content", ['title' => 'foo', 'file' => ['filename' => 'foo.zip']]];
        yield ["Field 'title' in 'extFields' is not valid: Bad", ['title' => 'bad']];
        yield ["Field 'count' in 'extFields' is not valid: Red needs less than 10", ['title' => 'foo', 'count' => 10]];
    }

    #[DataProvider('invalidProvider')]
    public function testInvalid(string $error, mixed $extFields): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/^' . preg_quote($error, '/') . '$/D');
        ExtFields::create($this->createType(), $extFields, [], false);
    }

    public function testNoFields(): void
    {
        $oType = new class () implements ApiFieldsInterface {
            use ApiFieldsTrait;

            public $enabled = true;
        };
        $this->assertSame([], ExtFields::describe($oType));
        $this->assertNull(ExtFields::read($oType, ['title' => 'foo']));
        $this->assertSame([], ExtFields::create($oType, null, ['title' => 'foo'], false)->prepare(['title' => 'foo']));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Field 'extFields' has an unknown field: title");
        ExtFields::create($oType, ['title' => 'foo'], [], false);
    }

    public function testConstraintsAreCheckedWithCurrentValues(): void
    {
        // The count was fine with the current colour
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Field 'count' in 'extFields' is not valid: Red needs less than 10");
        $this->getValues(['colour' => 'red'], ['title' => 'foo', 'colour' => 'green', 'count' => '10']);
    }

    public function testNotSupported(): void
    {
        $oType = $this->createType();
        $oType->enabled = false;
        $this->assertFalse(ExtFields::isSupported($oType));
        $this->assertFalse(ExtFields::isSupported(new class () {
            public $enabled = true;
        }));

        $this->expectException(\RuntimeException::class);
        ExtFields::create($oType, ['title' => 'foo'], [], true);
    }

    public function testPrepare(): void
    {
        // Only what was changed
        $aEntity = ['zonename' => 'foo', 'what' => '', 'width' => 1];
        $oExtFields = ExtFields::create($this->createType(), ['title' => 'foo'], $aEntity, false);
        $this->assertSame(['what' => 'foo', 'height' => 2], $oExtFields->prepare($aEntity));
    }

    public function testDescribe(): void
    {
        $this->assertSame(
            [
                ['name' => 'title', 'type' => 'string', 'required' => true, 'maxLength' => 5, 'description' => 'The title'],
                ['name' => 'colour', 'type' => 'string', 'required' => false, 'options' => ['red', 'green'], 'default' => 'red'],
            ],
            array_slice(ExtFields::describe($this->createType()), 0, 2),
        );
    }

    /**
     * @param array|null $aCurrent The entity, null for a new one
     */
    private function getValues(array $extFields, ?array $aCurrent = null): array
    {
        $oType = $this->createType();
        ExtFields::create($oType, $extFields, $aCurrent ?? [], null !== $aCurrent)->save(1);

        return array_map(
            static fn (mixed $value): mixed => $value instanceof ApiFile ? array_filter(get_object_vars($value)) : $value,
            get_object_vars($oType->saved),
        );
    }

    private function createType(): ApiFieldsInterface
    {
        return new class () implements ApiFieldsInterface {
            use ApiFieldsTrait;

            public $enabled = true;

            public ?object $saved = null;

            public function getApiFieldsClass(): string
            {
                return ExtFieldsTestFields::class;
            }

            public function readApiFields(array $aEntity): array
            {
                return $aEntity;
            }

            public function validateApiFields(object $fields, array $aEntity): array
            {
                return 'bad' === $fields->title ? ['title' => 'Bad'] : [];
            }

            public function prepareApiFields(object $fields, array &$aEntity): void
            {
                $aEntity['what'] = $fields->title;
                $aEntity['height'] = 2;
            }

            public function saveApiFields(int $id, object $fields): void
            {
                $this->saved = $fields;
            }
        };
    }
}

final class ExtFieldsTestFields
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 5, countUnit: Assert\Length::COUNT_BYTES)]
    #[ApiDescription('The title')]
    public ?string $title = null;

    #[Assert\Choice(callback: 'getColours')]
    public ?string $colour = 'red';

    public ?int $count = null;

    public ?bool $loop = null;

    public ?ApiFile $file = null;

    public static function getColours(): array
    {
        return ['red', 'green'];
    }

    #[Assert\Callback]
    public function validateCount(ExecutionContextInterface $oContext): void
    {
        if ('red' === $this->colour && $this->count >= 10) {
            $oContext->buildViolation('Red needs less than 10')->atPath('count')->addViolation();
        }
    }
}
