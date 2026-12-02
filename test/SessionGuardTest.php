<?php

declare(strict_types=1);

use App\Models\User;
use App\SessionGuard;

$resetSessionGuard = static function (): void {
    $_SESSION = [];
    $prop = new ReflectionProperty(SessionGuard::class, 'user');
    $prop->setValue(null, null);
};

return [
    'isUserLoggedIn returns false when session has no user_id' => function (TestRunner $t) use ($resetSessionGuard): void {
        $resetSessionGuard();
        $t->assertFalse(SessionGuard::isUserLoggedIn());
        $t->assertNull(SessionGuard::user());
        $t->assertFalse(SessionGuard::isAdminLoggedIn());
    },

    'login without credentials succeeds and sets session user_id' => function (TestRunner $t) use ($resetSessionGuard): void {
        $resetSessionGuard();
        $user = new User();
        $user->setRawAttributes([
            'id' => 42,
            'password' => password_hash('secret123', PASSWORD_DEFAULT),
        ]);

        $result = SessionGuard::login($user);

        $t->assertTrue($result);
        $t->assertTrue(SessionGuard::isUserLoggedIn());
        $t->assertSame(42, $_SESSION['user_id']);
    },

    'login with valid password succeeds' => function (TestRunner $t) use ($resetSessionGuard): void {
        $resetSessionGuard();
        $user = new User();
        $user->setRawAttributes([
            'id' => 7,
            'password' => password_hash('my_secure_pass', PASSWORD_DEFAULT),
        ]);

        $result = SessionGuard::login($user, ['password' => 'my_secure_pass']);

        $t->assertTrue($result);
        $t->assertTrue(SessionGuard::isUserLoggedIn());
        $t->assertSame(7, $_SESSION['user_id']);
    },

    'login with wrong password returns false and does not set session' => function (TestRunner $t) use ($resetSessionGuard): void {
        $resetSessionGuard();
        $user = new User();
        $user->setRawAttributes([
            'id' => 7,
            'password' => password_hash('my_secure_pass', PASSWORD_DEFAULT),
        ]);

        $result = SessionGuard::login($user, ['password' => 'wrong_pass']);

        $t->assertFalse($result);
        $t->assertFalse(SessionGuard::isUserLoggedIn());
        $t->assertArrayNotHasKey('user_id', $_SESSION);
    },
];
