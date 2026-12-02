<?php
/** @var \App\Models\Bill|null $bill */
$bill = $bill ?? null;
/** @var string $checkoutUrl */
$checkoutUrl = $checkoutUrl ?? '';
/** @var array<string, mixed> $fields */
$fields = $fields ?? [];
$this->layout("/layouts/default", ["title" => APPNAME]);
?>

<?php $this->start("page") ?>

<main class="container text-center py-5">
    <div class="py-4">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
        <h4 class="fw-bold mt-3">Đang chuyển hướng đến cổng thanh toán SePay...</h4>
        <p class="text-muted">Đơn hàng #<?= $this->e((string) ($bill->ma_hoa_don ?? '')) ?> - Số tiền: <?= number_format((float) ($bill->tong_tien ?? 0), 0, '.', ',') ?> VNĐ</p>
    </div>

    <form id="sepay-checkout-form" method="POST" action="<?= $this->e($checkoutUrl) ?>">
        <?php foreach ($fields as $name => $value): ?>
            <input type="hidden" name="<?= $this->e((string) $name) ?>" value="<?= $this->e((string) $value) ?>">
        <?php endforeach; ?>
        <noscript>
            <button type="submit" class="btn btn-primary">Tiếp tục thanh toán qua SePay</button>
        </noscript>
    </form>

    <script>
        document.getElementById('sepay-checkout-form').submit();
    </script>
</main>

<?php $this->stop() ?>
