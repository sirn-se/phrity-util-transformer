<?php

declare(strict_types=1);

namespace Phrity\Util\Transformer\Test;

use PHPUnit\Framework\TestCase;
use Phrity\Util\Transformer\{
    BasicTypeConverter,
    EnumConverter,
    FirstMatchResolver,
    FlattenEncoder,
    JsonSerializableConverter,
    ThrowableConverter,
    TransformerException,
    Type,
};

/**
 * Transformer test class.
 */
class FlattenEncoderTest extends TestCase
{
    public function testFlattenedArray(): void
    {
        $unflattened = [
            'a1' => [
                'b1' => [
                    'c1' => 111,
                    'c2' => 112,
                ],
            ],
            'a2' => 2,
        ];
        $expected = [
            'a1_b1_c1' => 111,
            'a1_b1_c2' => 112,
            'a2' => 2,
        ];
        $transformer = new FlattenEncoder('_');

        $this->assertTrue($transformer->canTransform($unflattened));
        $this->assertSame($expected, $transformer->transform($unflattened));
        $this->assertTrue($transformer->canTransform($unflattened, Type::ARRAY));
        $this->assertSame($expected, $transformer->transform($unflattened, Type::ARRAY));
        $this->assertFalse($transformer->canTransform($unflattened, Type::STRING));
    }

    public function testFlattenedObject(): void
    {
        $unflattened = (object)[
            'a1' => (object)[
                'b1' => (object)[
                    'c1' => 111,
                    'c2' => 112,
                ],
            ],
            'a2' => 2,
        ];
        $expected = [
            'a1.b1.c1' => 111,
            'a1.b1.c2' => 112,
            'a2' => 2,
        ];
        $transformer = new FlattenEncoder('.');

        $this->assertTrue($transformer->canTransform($unflattened));
        $this->assertSame($expected, $transformer->transform($unflattened));
        $this->assertTrue($transformer->canTransform($unflattened, Type::ARRAY));
        $this->assertSame($expected, $transformer->transform($unflattened, Type::ARRAY));
    }

    public function testInlineTransformer(): void
    {
        $unflattened = [
            'enum' => TestBasicEnum::Yes,
            'json' => new TestJsonSerializableObject(['a' => 1]),
            'exception' => new TransformerException('test error'),
        ];
        $expected = [
            'enum/name' => 'Yes',
            'json/a' => 1,
            'exception/type' => 'Phrity\Util\Transformer\TransformerException',
            'exception/message' => 'test error',
            'exception/code' => 0,
        ];
        $transformer = new FlattenEncoder('/', new FirstMatchResolver([
            new EnumConverter(),
            new ThrowableConverter(),
            new JsonSerializableConverter(),
            new BasicTypeConverter(),
        ]));

        $this->assertTrue($transformer->canTransform($unflattened));
        $this->assertSame($expected, $transformer->transform($unflattened));
        $this->assertTrue($transformer->canTransform($unflattened, Type::ARRAY));
        $this->assertSame($expected, $transformer->transform($unflattened, Type::ARRAY));
    }

    public function testAdditionalCases(): void
    {
        $unflattened = [];
        $transformer = new FlattenEncoder('.');

        $this->assertFalse($transformer->canTransform($unflattened, Type::STRING));
        $this->assertFalse($transformer->canTransform($unflattened, Type::OBJECT));
        $this->assertSame('a string', $transformer->transform('a string'));
    }

    public function testNoSeparator(): void
    {
        $unflattened = [
            'a1' => [
                'b1' => [
                    'c1' => 111,
                    'c2' => 112,
                ],
            ],
            'a2' => 2,
        ];
        $transformer = new FlattenEncoder('');
        $this->assertSame($unflattened, $transformer->transform($unflattened));
    }

    public function testEnumConverterUnsupported(): void
    {
        $transformer = new FlattenEncoder('.');
        $this->expectException(TransformerException::class);
        $this->expectExceptionMessage("Flattening to 'boolean' is not supported.");
        $transformer->transform([], Type::BOOLEAN);
    }
}
