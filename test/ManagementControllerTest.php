<?php

declare(strict_types=1);

use App\Controllers\Manage\ManagementController;

$invokeManage = static function (string $methodName, array $args): mixed {
    $refClass = new ReflectionClass(ManagementController::class);
    $instance = $refClass->newInstanceWithoutConstructor();
    $method = $refClass->getMethod($methodName);
    return $method->invokeArgs($instance, $args);
};

return [
    'ManagementController::filterProductData maps expected fields and defaults sold to 0' => function (TestRunner $t) use ($invokeManage): void {
        $filtered = $invokeManage('filterProductData', [[
            'ma_sach' => 'S001',
            'ten_sach' => 'Refactoring',
            'gia_sach' => 200000,
            'khuyen_mai' => 15,
            'ma_loai_sach' => 'IT',
            'ma_tac_gia' => 'TG01',
            'ma_nxb' => 'NXB01',
            'so_luong' => 10,
            'mo_ta' => 'Improving the design of existing code.',
        ]]);

        $t->assertSame('S001', $filtered['ma_sach']);
        $t->assertSame('Refactoring', $filtered['ten_sach']);
        $t->assertSame(0, $filtered['sold']);
        $t->assertSame(10, $filtered['so_luong']);
    },

    'ManagementController::filterUserData validates email and preserves fields' => function (TestRunner $t) use ($invokeManage): void {
        $filtered = $invokeManage('filterUserData', [[
            'name' => 'Nguyen Van A',
            'email' => 'a@example.com',
            'phone' => '0912345678',
            'address' => 'Can Tho',
        ]]);

        $t->assertSame('Nguyen Van A', $filtered['name']);
        $t->assertSame('a@example.com', $filtered['email']);
        $t->assertSame('0912345678', $filtered['phone']);
        $t->assertSame('Can Tho', $filtered['address']);
    },

    'ManagementController::filterPassData extracts password fields with null defaults' => function (TestRunner $t) use ($invokeManage): void {
        $filtered = $invokeManage('filterPassData', [[
            'password' => 'oldpass',
            'new_password' => 'newpass123',
        ]]);

        $t->assertSame('oldpass', $filtered['password']);
        $t->assertSame('newpass123', $filtered['new_password']);
        $t->assertNull($filtered['password_confirmation']);
    },
];
