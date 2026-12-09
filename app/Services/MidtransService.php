<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class MidtransService
{
    public function serverKey(): string
    {
        return trim((string) config('services.midtrans.server_key', ''));
    }

    public function clientKey(): string
    {
        return trim((string) config('services.midtrans.client_key', ''));
    }

    public function isProduction(): bool
    {
        return (bool) config('services.midtrans.is_production', false);
    }

    public function isConfigured(): bool
    {
        return $this->serverKey() !== '';
    }

    public function snapApiUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    public function coreApiBaseUrl(): string
    {
        return $this->isProduction()
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    /**
     * Create a Midtrans Snap transaction restricted to QRIS.
     *
     * @return array{token: string, redirect_url: string|null}
     */
    public function createSnapTransaction(Booking $booking, TicketType $ticketType, User $user): array
    {
        $serverKey = $this->serverKey();
        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi pada server.');
        }

        $payload = [
            'transaction_details' => [
                'order_id' => $booking->code,
                'gross_amount' => (int) $booking->total_price,
            ],
            'item_details' => [
                [
                    'id' => (string) $ticketType->slug,
                    'price' => (int) $booking->unit_price,
                    'quantity' => (int) $booking->qty,
                    'name' => Str::limit($ticketType->name, 50, ''),
                ],
            ],
            'customer_details' => [
                'first_name' => Str::limit($user->name, 50, ''),
                'email' => $user->email,
            ],
            'enabled_payments' => ['other_qris'],
        ];

        /** @var Response $response */
        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(15)
            ->post($this->snapApiUrl(), $payload);

        $data = $response->json();

        if (!$response->successful() || empty($data['token'])) {
            $err = is_array($data['error_messages'] ?? null)
                ? implode(', ', $data['error_messages'])
                : ($data['status_message'] ?? 'Gagal membuat transaksi Midtrans Snap.');
            throw new RuntimeException($err);
        }

        return [
            'token' => $data['token'],
            'redirect_url' => $data['redirect_url'] ?? null,
        ];
    }

    /**
     * Fetch transaction status directly from Midtrans Core API.
     */
    public function fetchTransactionStatus(string $orderId): array
    {
        $serverKey = $this->serverKey();
        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi pada server.');
        }

        /** @var Response $response */
        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(15)
            ->get($this->coreApiBaseUrl().'/'.urlencode($orderId).'/status');

        $data = $response->json() ?? [];
        if ($response->status() === 404 || (string) ($data['status_code'] ?? '') === '404') {
            return ['transaction_status' => 'pending'];
        }
        if (!$response->successful()) {
            throw new RuntimeException($data['status_message'] ?? 'Gagal memeriksa status transaksi Midtrans.');
        }

        return $data;
    }

    public function verifyWebhookSignature(string $orderId, string $statusCode, string $grossAmount, string $signatureKey): bool
    {
        $serverKey = $this->serverKey();
        if ($serverKey === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signatureKey);
    }

    public function mapBookingStatus(?string $transactionStatus, ?string $fraudStatus = null): string
    {
        return match ($transactionStatus) {
            'capture' => ($fraudStatus === 'challenge') ? 'Menunggu' : 'Dikonfirmasi',
            'settlement' => 'Dikonfirmasi',
            'pending' => 'Menunggu',
            'deny', 'cancel', 'expire', 'failure' => 'Dibatalkan',
            default => 'Menunggu',
        };
    }
}
