<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Bill;
use App\Models\BillDetail;
use App\Services\SePayService;
use App\SessionGuard as Guard;

class PaymentController extends Controller
{
    private SePayService $sepay;

    public function __construct()
    {
        parent::__construct();
        $this->sepay = new SePayService();
    }

    public function sepayCheckout(int|string $billId): void
    {
        if (!Guard::user()) {
            redirect('/bookstore/public/login');
            return;
        }

        $bill = Bill::where('ma_hoa_don', $billId)->first();
        if (!$bill) {
            redirect('/bookstore/public/payHistory');
            return;
        }

        $appUrl = rtrim($_ENV['APP_URL'] ?? 'http://localhost:8000', '/');
        $basePath = defined('BASE_URL') ? BASE_URL : '/bookstore/public';
        $callbackBase = $appUrl . $basePath;

        $invoiceNumber = 'BILL_' . $bill->ma_hoa_don;
        $fields = $this->sepay->buildCheckoutFields(
            orderAmount: (int) $bill->tong_tien,
            orderInvoiceNumber: $invoiceNumber,
            orderDescription: 'Thanh toan don hang #' . $bill->ma_hoa_don,
            successUrl: $callbackBase . '/sepay/success?mhd=' . $bill->ma_hoa_don,
            errorUrl: $callbackBase . '/sepay/error?mhd=' . $bill->ma_hoa_don,
            cancelUrl: $callbackBase . '/sepay/cancel?mhd=' . $bill->ma_hoa_don,
            customerId: (string) $bill->id
        );

        $this->sendPage('cart/sepay_checkout', [
            'checkoutUrl' => $this->sepay->getCheckoutUrl(),
            'fields' => $fields,
            'bill' => $bill,
        ]);
    }

    public function sepaySuccess(): void
    {
        $billId = $_GET['mhd'] ?? null;
        if (!$billId) {
            redirect('/bookstore/public/payHistory');
            return;
        }

        $this->sendPage('cart/pay', [
            'bill' => BillDetail::join('sach', 'sach.ma_sach', '=', 'chitiethoadon.ma_sach')
                ->where('ma_hoa_don', $billId)
                ->get(),
            'billdetail' => Bill::where('ma_hoa_don', $billId)->get(),
        ]);
    }

    public function sepayError(): void
    {
        $_SESSION['errors'][] = 'Thanh toán SePay không thành công. Vui lòng thử lại hoặc kiểm tra lịch sử đơn hàng.';
        redirect('/bookstore/public/payHistory');
    }

    public function sepayCancel(): void
    {
        $_SESSION['errors'][] = 'Bạn đã hủy thanh toán SePay.';
        redirect('/bookstore/public/payHistory');
    }

    public function sepayIpn(): void
    {
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $incomingSecretKey = $headers['X-Secret-Key']
            ?? $headers['x-secret-key']
            ?? $_SERVER['HTTP_X_SECRET_KEY']
            ?? '';

        if (!$this->sepay->verifyIpnSecret((string) $incomingSecretKey)) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Unauthorized']);
            return;
        }

        $inputJson = file_get_contents('php://input');
        $payload = json_decode($inputJson ?: '', true);

        if (!is_array($payload) || !isset($payload['notification_type'])) {
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Invalid payload']);
            return;
        }

        $notificationType = $payload['notification_type'];
        $orderInfo = $payload['order'] ?? [];
        $orderStatus = $orderInfo['order_status'] ?? '';
        $invoiceNumber = (string) ($orderInfo['order_invoice_number'] ?? $orderInfo['order_id'] ?? '');

        if ($notificationType === 'ORDER_PAID' && $orderStatus === 'CAPTURED' && $invoiceNumber !== '') {
            $billId = str_starts_with($invoiceNumber, 'BILL_')
                ? substr($invoiceNumber, 5)
                : $invoiceNumber;

            $bill = Bill::where('ma_hoa_don', $billId)->first();
            if ($bill) {
                $bill->update([
                    'trang_thai_thanh_toan' => 'Đã thanh toán',
                ]);
            }
        }

        http_response_code(200);
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
    }
}
