[Documentation](../../README.md) / Flatten Encoder

## Introduction

The `FlattenEncoder` flattens everything into shallow array with concatenated keys.

## Using the encoder

```php
$encoder = new FlattenEncoder('_');
$unflattened = [
    'a1' => [
        'b1' => [
            'c1' => 111,
            'c2' => 112,
        ],
    ],
    'a2' => 2,
];
$encoder->canTransform($unflattened); // -> bool
$result = $encoder->transform($unflattened); // -> mixed output

/*
$result => [
    'a1_b1_c1' => 111,
    'a1_b1_c2' => 112,
    'a2' => 2,
];
*/
```

## Using embedded transformer

By default it will use BasicTypeConverter to convert objects.
Optionally a transformer can be provided which will be used to transform content.

```php
$encoder = new FlattenEncoder('.', new FirstMatchResolver([
    new EnumConverter(),
    new ThrowableConverter(),
    new JsonSerializableConverter(),
    new BasicTypeConverter(),
]));
```