<?php

declare(strict_types=1);

use App\Models\Product;

$validProductData = static fn (): array => [
    'ten_sach' => 'Clean Code',
    'gia_sach' => 150000,
    'khuyen_mai' => 10,
    'so_luong' => 20,
    'hinh_anh' => 'clean-code.jpg',
    'mo_ta' => 'A handbook of agile software craftsmanship.',
];

return [
    'Product model metadata is configured correctly' => function (TestRunner $t): void {
        $product = new Product();
        $t->assertSame('sach', $product->getTable());
        $t->assertSame('ma_sach', $product->getKeyName());
        $t->assertSame('string', $product->getKeyType());
        $t->assertFalse($product->getIncrementing());
        $t->assertFalse($product->usesTimestamps());
    },

    'validate returns no errors for valid product data' => function (TestRunner $t) use ($validProductData): void {
        $errors = Product::validate($validProductData());
        $t->assertEmpty($errors);
    },

    'validate allows zero price and zero discount' => function (TestRunner $t) use ($validProductData): void {
        $data = $validProductData();
        $data['gia_sach'] = 0;
        $data['khuyen_mai'] = 0;

        $errors = Product::validate($data);
        $t->assertEmpty($errors);
    },

    'validate skips hinh_anh check when key is omitted on update' => function (TestRunner $t) use ($validProductData): void {
        $data = $validProductData();
        unset($data['hinh_anh']);

        $errors = Product::validate($data);
        $t->assertEmpty($errors);
    },

    'validate rejects empty hinh_anh when key exists' => function (TestRunner $t) use ($validProductData): void {
        $data = $validProductData();
        $data['hinh_anh'] = null;

        $errors = Product::validate($data);
        $t->assertArrayHasKey('hinh_anh', $errors);
    },

    'validate rejects negative price and discount over 100' => function (TestRunner $t) use ($validProductData): void {
        $data = $validProductData();
        $data['gia_sach'] = -1000;
        $data['khuyen_mai'] = 150;

        $errors = Product::validate($data);
        $t->assertArrayHasKey('gia_sach', $errors);
        $t->assertArrayHasKey('khuyen_mai', $errors);
    },

    'validate rejects zero or negative quantity' => function (TestRunner $t) use ($validProductData): void {
        $data = $validProductData();
        $data['so_luong'] = 0;

        $errors = Product::validate($data);
        $t->assertArrayHasKey('so_luong', $errors);
    },

    'validate rejects missing name and description over 500 chars' => function (TestRunner $t) use ($validProductData): void {
        $data = $validProductData();
        $data['ten_sach'] = '';
        $data['mo_ta'] = str_repeat('a', 501);

        $errors = Product::validate($data);
        $t->assertArrayHasKey('ten_sach', $errors);
        $t->assertArrayHasKey('mo_ta', $errors);
    },
];
