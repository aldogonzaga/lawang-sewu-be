<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    public function __construct(private readonly MidtransService $midtrans)
    {
    }

    public function handle(Request $request): JsonResponse
    {
        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signatureKey = (string) $request->input('signature_key', '');

        if (!$this->midtrans->verifyWebhookSignature($orderId, $statusCode, $grossAmount, $signatureKey)) {
            return response()->json(['message' => 'Invalid signature.'], 403);
        }

        $booking = Booking::where('code', $orderId)->first();
        if (!$booking) {
            return response()->json(['message' => 'Booking not found.'], 404);
        }

        $nextStatus = $this->midtrans->mapBookingStatus(
            $request->input('transaction_status'),
            $request->input('fraud_status')
        );

        $booking->status = $nextStatus;
        $booking->save();

        return response()->json(['ok' => true, 'status' => $booking->status]);
    }
}
