<?php

declare(strict_types=1);

use App\Controllers\Auth\LoginController;
use App\Controllers\Auth\RegisterController;

$invokeProtected = static function (string $class, string $methodName, array $args): mixed {
    $refClass = new ReflectionClass($class);
    $instance = $refClass->newInstanceWithoutConstructor();
    $method = $refClass->getMethod($methodName);
    return $method->invokeArgs($instance, $args);
};

return [
    'RegisterController::filterUserData sanitizes inputs properly' => function (TestRunner $t) use ($invokeProtected): void {
        $filtered = $invokeProtected(RegisterController::class, 'filterUserData', [[
            'name' => '  <b>john_doe</b>  ',
            'email' => '  john@example.com ',
            'phone' => '090-123-4567',
            'address' => ' <script>alert(1)</script>123 Le Loi ',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]]);

        $t->assertSame('john_doe', $filtered['name']);
        $t->assertSame('john@example.com', $filtered['email']);
        $t->assertSame('0901234567', $filtered['phone']);
        $t->assertSame('alert(1)123 Le Loi', $filtered['address']);
        $t->assertSame('secret123', $filtered['password']);
    },

    'RegisterController::validateUserData passes for valid data' => function (TestRunner $t) use ($invokeProtected): void {
        $errors = $invokeProtected(RegisterController::class, 'validateUserData', [[
            'name' => 'john_doe',
            'email' => 'john@example.com',
            'phone' => '0901234567',
            'address' => '123 Le Loi, HCM',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]]);

        $t->assertEmpty($errors);
    },

    'RegisterController::validateUserData rejects invalid fields' => function (TestRunner $t) use ($invokeProtected): void {
        $errors = $invokeProtected(RegisterController::class, 'validateUserData', [[
            'name' => 'ab',
            'email' => 'invalid-email',
            'phone' => '12345',
            'address' => '123',
            'password' => '123',
            'password_confirmation' => '456',
        ]]);

        $t->assertArrayHasKey('name', $errors);
        $t->assertArrayHasKey('email', $errors);
        $t->assertArrayHasKey('phone', $errors);
        $t->assertArrayHasKey('address', $errors);
        $t->assertArrayHasKey('password', $errors);
        $t->assertArrayHasKey('password_confirmation', $errors);
    },

    'LoginController::filterUserCredentials validates email and keeps password' => function (TestRunner $t) use ($invokeProtected): void {
        $valid = $invokeProtected(LoginController::class, 'filterUserCredentials', [[
            'email' => 'user@example.com',
            'password' => 'pass123',
        ]]);
        $invalid = $invokeProtected(LoginController::class, 'filterUserCredentials', [[
            'email' => 'bad-email',
        ]]);

        $t->assertSame('user@example.com', $valid['email']);
        $t->assertSame('pass123', $valid['password']);
        $t->assertFalse($invalid['email']);
        $t->assertNull($invalid['password']);
    },
];
