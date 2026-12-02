<?php

declare(strict_types=1);

return [
    'http_accept_json returns false when HTTP_ACCEPT is missing' => function (TestRunner $t): void {
        unset($_SERVER['HTTP_ACCEPT']);
        $t->assertFalse(http_accept_json());
    },

    'http_accept_json returns true when HTTP_ACCEPT contains application/json' => function (TestRunner $t): void {
        $_SERVER['HTTP_ACCEPT'] = 'text/html, Application/JSON, */*';
        $t->assertTrue(http_accept_json());
        unset($_SERVER['HTTP_ACCEPT']);
    },

    'http_accept_json returns false for non-json accept header' => function (TestRunner $t): void {
        $_SERVER['HTTP_ACCEPT'] = 'text/html,application/xhtml+xml';
        $t->assertFalse(http_accept_json());
        unset($_SERVER['HTTP_ACCEPT']);
    },

    'session_get_once returns default when key is absent' => function (TestRunner $t): void {
        $_SESSION = [];
        $t->assertSame('fallback', session_get_once('missing_key', 'fallback'));
        $t->assertNull(session_get_once('missing_key'));
    },

    'session_get_once returns value and removes key from session' => function (TestRunner $t): void {
        $_SESSION = ['flash_msg' => 'Saved!'];
        $firstRead = session_get_once('flash_msg');
        $secondRead = session_get_once('flash_msg', 'empty');

        $t->assertSame('Saved!', $firstRead);
        $t->assertSame('empty', $secondRead);
        $t->assertArrayNotHasKey('flash_msg', $_SESSION);
    },
];
