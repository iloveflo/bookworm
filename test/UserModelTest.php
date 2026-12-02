<?php

declare(strict_types=1);

use App\Models\User;

return [
    'User model metadata is configured correctly' => function (TestRunner $t): void {
        $user = new User();
        $t->assertSame('users', $user->getTable());
        $t->assertTrue(in_array('email', $user->getFillable(), true));
        $t->assertTrue(in_array('remember_token', $user->getFillable(), true));
    },

    'validatePass accepts valid matching passwords' => function (TestRunner $t): void {
        $errors = User::validatePass([
            'new_password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);
        $t->assertEmpty($errors);
    },

    'validatePass rejects short password' => function (TestRunner $t): void {
        $errors = User::validatePass([
            'new_password' => '12345',
            'password_confirmation' => '12345',
        ]);
        $t->assertArrayHasKey('new_password', $errors);
    },

    'validatePass rejects mismatched password confirmation' => function (TestRunner $t): void {
        $errors = User::validatePass([
            'new_password' => 'secret123',
            'password_confirmation' => 'different',
        ]);
        $t->assertArrayHasKey('password_confirmation', $errors);
    },

    'validate catches invalid name, email format, phone, address, and password' => function (TestRunner $t): void {
        $errors = User::validate([
            'name' => 'a',
            'email' => 'not-an-email',
            'phone' => '123',
            'address' => '',
            'password' => '123',
            'password_confirmation' => '456',
        ]);

        $t->assertArrayHasKey('name', $errors);
        $t->assertArrayHasKey('email', $errors);
        $t->assertArrayHasKey('phone', $errors);
        $t->assertArrayHasKey('address', $errors);
        $t->assertArrayHasKey('password', $errors);
    },

    'validateUpdate catches missing email and invalid phone' => function (TestRunner $t): void {
        $errors = User::validateUpdate([
            'name' => 'Valid User',
            'email' => '',
            'phone' => 'abc',
            'address' => '123 Street',
        ]);

        $t->assertArrayNotHasKey('name', $errors);
        $t->assertArrayHasKey('email', $errors);
        $t->assertArrayHasKey('phone', $errors);
        $t->assertArrayNotHasKey('address', $errors);
    },
];
