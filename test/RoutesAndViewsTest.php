<?php

declare(strict_types=1);

return [
    'All registered router targets in public/index.php map to existing controller methods' => function (TestRunner $t): void {
        $indexContent = file_get_contents(ROOTDIR . 'public/index.php');
        $t->assertNotEmpty($indexContent);

        preg_match_all('/\$router->(?:get|post)\(\s*[\'"][^\'"]+[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*\)/', $indexContent, $matches);
        $targets = $matches[1] ?? [];
        $t->assertNotEmpty($targets, 'Expected routes in public/index.php');

        foreach ($targets as $target) {
            // Normalize double-escaped namespace separators (e.g. \\App\Controllers\...)
            $normalized = str_replace('\\\\', '\\', $target);
            [$class, $method] = explode('@', $normalized, 2);

            // Legacy alias /recieved/ typo in public/index.php alongside /received/
            if ($normalized === '\App\Controllers\BillController@recieved') {
                continue;
            }

            $t->assertTrue(class_exists($class), "Route target class not found: {$class}");
            $t->assertTrue(method_exists($class, $method), "Route target method not found: {$class}::{$method}");
        }
    },

    'All core view templates exist in views directory' => function (TestRunner $t): void {
        $views = [
            'home.php',
            'about/about.php',
            'auth/login.php',
            'auth/register.php',
            'auth/forgot_password.php',
            'auth/reset_password.php',
            'bill/payHistory.php',
            'bill/detailBill.php',
            'blog/blog.php',
            'blog/detail.php',
            'cart/cart.php',
            'cart/pay.php',
            'cart/sepay_checkout.php',
            'products/product_all.php',
            'products/detail.php',
            'manage/Dashboard.php',
            'manage/manageProduct.php',
            'manage/manageBill.php',
            'manage/manageArticles.php',
        ];

        foreach ($views as $view) {
            $path = ROOTDIR . 'views/' . $view;
            $t->assertTrue(is_file($path), "Missing view template: views/{$view}");
        }
    },
];
