<?php

declare(strict_types=1);

use App\Models\Article;
use App\Models\Bill;
use App\Models\BillDetail;
use App\Models\Cart;
use App\Models\NhaXuatBan;
use App\Models\ProductType;
use App\Models\TacGia;
use App\Models\User;
use Illuminate\Database\ConnectionResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\MySqlConnection;

if (Model::getConnectionResolver() === null) {
    $connection = new MySqlConnection(static fn () => null);
    $resolver = new ConnectionResolver(['default' => $connection]);
    $resolver->setDefaultConnection('default');
    Model::setConnectionResolver($resolver);
}

return [
    'Article model metadata and admin relation are configured' => function (TestRunner $t): void {
        $article = new Article();
        $t->assertSame('articles', $article->getTable());
        $t->assertSame('article_id', $article->getKeyName());
        $t->assertSame(['admin_id', 'title', 'summary', 'content', 'thumbnail', 'status'], $article->getFillable());
        $t->assertTrue($article->admin() instanceof BelongsTo);
    },

    'User model articles relation is HasMany' => function (TestRunner $t): void {
        $user = new User();
        $t->assertTrue($user->articles() instanceof HasMany);
    },

    'Bill model metadata is configured correctly' => function (TestRunner $t): void {
        $bill = new Bill();
        $t->assertSame('hoadon', $bill->getTable());
        $t->assertSame('ma_hoa_don', $bill->getKeyName());
        $t->assertFalse($bill->usesTimestamps());
        $t->assertTrue(in_array('trang_thai_thanh_toan', $bill->getFillable(), true));
        $t->assertTrue(in_array('tong_tien', $bill->getFillable(), true));
    },

    'BillDetail model metadata is configured correctly' => function (TestRunner $t): void {
        $detail = new BillDetail();
        $t->assertSame('chitiethoadon', $detail->getTable());
        $t->assertSame(['ma_hoa_don', 'ma_sach'], $detail->getKeyName());
        $t->assertFalse($detail->getIncrementing());
        $t->assertFalse($detail->usesTimestamps());
        $t->assertSame(['ma_hoa_don', 'ma_sach', 'so_luong_sp'], $detail->getFillable());
    },

    'Cart model metadata is configured correctly' => function (TestRunner $t): void {
        $cart = new Cart();
        $t->assertSame('giohang', $cart->getTable());
        $t->assertSame(['id', 'ma_sach'], $cart->getKeyName());
        $t->assertFalse($cart->getIncrementing());
        $t->assertFalse($cart->usesTimestamps());
        $t->assertSame(['ma_sach', 'id', 'so_luong_sach'], $cart->getFillable());
    },

    'ProductType model metadata is configured correctly' => function (TestRunner $t): void {
        $type = new ProductType();
        $t->assertSame('loaisach', $type->getTable());
        $t->assertSame('ma_loai_sach', $type->getKeyName());
        $t->assertFalse($type->getIncrementing());
        $t->assertSame(['ma_loai_sach', 'ten_loai_sach'], $type->getFillable());
    },

    'TacGia model metadata is configured correctly' => function (TestRunner $t): void {
        $author = new TacGia();
        $t->assertSame('tacgia', $author->getTable());
        $t->assertSame('ma_tac_gia', $author->getKeyName());
        $t->assertFalse($author->getIncrementing());
        $t->assertSame(['ma_tac_gia', 'ten_tac_gia'], $author->getFillable());
    },

    'NhaXuatBan model metadata is configured correctly' => function (TestRunner $t): void {
        $publisher = new NhaXuatBan();
        $t->assertSame('nhaxuatban', $publisher->getTable());
        $t->assertSame('ma_nxb', $publisher->getKeyName());
        $t->assertFalse($publisher->getIncrementing());
        $t->assertSame(['ma_nxb', 'ten_nxb', 'sdt_nxb', 'dia_chi_nxb'], $publisher->getFillable());
    },
];
