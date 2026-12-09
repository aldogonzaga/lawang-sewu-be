<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\TicketType;
use App\Services\MidtransService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BookingController extends Controller
{
    public function __construct(private readonly MidtransService $midtrans)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $bookings = Booking::where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->get()
            ->map(fn (Booking $b) => $b->toVisitorArray());

        return response()->json(['bookings' => $bookings]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ticketType' => ['required', 'string'],
            'date' => ['required', 'date'],
            'qty' => ['required', 'integer', 'min:1', 'max:50'],
            'paymentMethod' => ['required', 'string', 'max:100'],
            'simulateOutcome' => ['nullable', 'in:success,failed'],
        ], [
            'ticketType.required' => 'Jenis tiket wajib dipilih.',
            'date.required' => 'Tanggal kunjungan wajib diisi.',
            'qty.min' => 'Minimal pemesanan 1 tiket.',
        ]);

        $ticketTypeKey = $validated['ticketType'];
        $ticketType = ctype_digit($ticketTypeKey)
            ? TicketType::where('id', (int) $ticketTypeKey)->orWhere('slug', $ticketTypeKey)->first()
            : TicketType::where('slug', $ticketTypeKey)->first();

        if (!$ticketType || !$ticketType->active) {
            return response()->json([
                'message' => 'Jenis tiket yang dipilih tidak tersedia.',
            ], 422);
        }

        $visitDate = Carbon::parse($validated['date'])->format('Y-m-d');
        $dateCompact = Carbon::parse($validated['date'])->format('Ymd');
        $user = $request->user();
        $totalPrice = $ticketType->price * (int) $validated['qty'];
        $useMidtrans = $this->midtrans->isConfigured() && $totalPrice > 0;

        $initialStatus = $useMidtrans
            ? 'Menunggu'
            : (($validated['simulateOutcome'] ?? 'success') === 'failed' ? 'Dibatalkan' : 'Dikonfirmasi');

        $booking = DB::transaction(function () use ($validated, $ticketType, $initialStatus, $visitDate, $dateCompact, $user, $totalPrice) {
            $prefix = 'LW-'.$dateCompact.'-';
            $existingCount = Booking::where('code', 'like', $prefix.'%')->count();
            $seq = $existingCount + 1;
            do {
                $code = $prefix.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
                $seq++;
            } while (Booking::where('code', $code)->exists());

            return Booking::create([
                'code' => $code,
                'user_id' => $user->id,
                'ticket_type_id' => $ticketType->id,
                'visitor_name' => $user->name,
                'ticket_name' => $ticketType->name,
                'variant' => $ticketType->slug,
                'museum' => 'Museum Lawang Sewu',
                'visit_date' => $visitDate,
                'visit_time' => '08.00 - 16.00 WIB',
                'qty' => (int) $validated['qty'],
                'unit_price' => $ticketType->price,
                'total_price' => $totalPrice,
                'payment_method' => $validated['paymentMethod'],
                'status' => $initialStatus,
                'used' => false,
            ]);
        });

        if (!$useMidtrans) {
            return response()->json([
                'booking' => $booking->toVisitorArray(),
                'snapToken' => null,
            ], 201);
        }

        try {
            $snap = $this->midtrans->createSnapTransaction($booking, $ticketType, $user);
        } catch (RuntimeException $e) {
            $booking->delete();

            return response()->json([
                'message' => 'Midtrans: '.$e->getMessage(),
            ], 422);
        }

        return response()->json([
            'booking' => $booking->toVisitorArray(),
            'snapToken' => $snap['token'],
            'redirectUrl' => $snap['redirect_url'],
            'clientKey' => $this->midtrans->clientKey(),
            'isProduction' => $this->midtrans->isProduction(),
        ], 201);
    }

    public function syncPayment(Request $request, string $code): JsonResponse
    {
        $booking = Booking::where('code', $code)->firstOrFail();

        if ($booking->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json(['message' => 'Tidak memiliki akses ke tiket ini.'], 403);
        }

        if ($this->midtrans->isConfigured() && $booking->total_price > 0) {
            try {
                $statusData = $this->midtrans->fetchTransactionStatus($booking->code);
                $mapped = $this->midtrans->mapBookingStatus(
                    $statusData['transaction_status'] ?? null,
                    $statusData['fraud_status'] ?? null
                );

                if ($mapped !== $booking->status) {
                    $booking->status = $mapped;
                    $booking->save();
                }
            } catch (RuntimeException $e) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'booking' => $booking->toVisitorArray(),
                ], 422);
            }
        }

        return response()->json([
            'booking' => $booking->toVisitorArray(),
        ]);
    }

    public function show(Request $request, string $code): JsonResponse
    {
        $booking = Booking::where('code', $code)->firstOrFail();

        if ($booking->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json(['message' => 'Tidak memiliki akses ke tiket ini.'], 403);
        }

        return response()->json([
            'booking' => $booking->toVisitorArray(),
        ]);
    }
}
