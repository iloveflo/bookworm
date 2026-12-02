<?php

declare(strict_types=1);

use App\Controllers\ArticleController;
use App\Controllers\Auth\ForgotPasswordController;
use App\Controllers\Auth\LoginController;
use App\Controllers\Auth\RegisterController;
use App\Controllers\BillController;
use App\Controllers\CartController;
use App\Controllers\Controller;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\Manage\ManagementController;
use App\Controllers\PaymentController;
use App\Controllers\ProductController;

return [
    'Base Controller initializes Plates Engine and manages form session values' => function (TestRunner $t): void {
        $_SESSION = [];
        $controller = new Controller();
        $ref = new ReflectionClass(Controller::class);

        $saveCreate = $ref->getMethod('saveFormValues');
        $getCreate = $ref->getMethod('getSavedFormValues');
        $saveUpdate = $ref->getMethod('saveUpdateFormValues');
        $getUpdate = $ref->getMethod('getSavedUpdateFormValues');

        $saveCreate->invoke($controller, ['name' => 'Book A', 'password' => 'secret'], ['password']);
        $savedCreate = $getCreate->invoke($controller);
        $t->assertSame(['name' => 'Book A'], $savedCreate);
        $t->assertSame([], $getCreate->invoke($controller));

        $saveUpdate->invoke($controller, ['title' => 'Updated', 'token' => 'abc'], ['token']);
        $savedUpdate = $getUpdate->invoke($controller);
        $t->assertSame(['title' => 'Updated'], $savedUpdate);
        $t->assertSame([], $getUpdate->invoke($controller));
    },

    'All application controllers exist and expose expected action methods' => function (TestRunner $t): void {
        $expected = [
            HomeController::class => ['index', 'about', 'search'],
            ArticleController::class => ['index', 'show'],
            ProductController::class => ['product', 'productOfType', 'detailProduct'],
            BillController::class => ['payHistory', 'detailBill', 'cancel', 'received'],
            CartController::class => ['addCart', 'del', 'cart', 'delCart', 'pay'],
            DashboardController::class => ['index'],
            PaymentController::class => ['sepayCheckout', 'sepaySuccess', 'sepayError', 'sepayCancel', 'sepayIpn'],
            ForgotPasswordController::class => ['showForm', 'sendResetLink', 'showResetForm', 'resetPassword'],
            LoginController::class => ['showLoginForm', 'login', 'logout', 'loginGoogle', 'callbackGoogle', 'loginFacebook', 'callbackFacebook'],
            RegisterController::class => ['showRegisterForm', 'register'],
            ManagementController::class => ['getAllProducts', 'createProduct', 'update', 'delete', 'manageBill', 'indexArticles'],
        ];

        foreach ($expected as $class => $methods) {
            $t->assertTrue(class_exists($class), "Missing controller {$class}");
            foreach ($methods as $method) {
                $t->assertTrue(method_exists($class, $method), "Missing method {$class}::{$method}");
            }
        }
    },

    'PaymentController::sepayIpn returns 401 JSON when X-Secret-Key is invalid' => function (TestRunner $t): void {
        $_ENV['SEPAY_SECRET_KEY'] = 'expected_secret';
        $_SERVER['HTTP_X_SECRET_KEY'] = 'invalid_secret';

        $controller = new PaymentController();
        ob_start();
        $controller->sepayIpn();
        $output = ob_get_clean();

        $decoded = json_decode($output ?: '', true);
        $t->assertSame(401, http_response_code());
        $t->assertSame(['error' => 'Unauthorized'], $decoded);

        unset($_SERVER['HTTP_X_SECRET_KEY']);
        http_response_code(200);
    },
];
