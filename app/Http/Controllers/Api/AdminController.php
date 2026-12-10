<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Booking;
use App\Models\TicketType;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $range = $request->query('range', '7') === '30' ? 30 : 7;
        $today = Carbon::today();

        $totalBookings = Booking::count();
        $todayVisitors = (int) Booking::whereDate('visit_date', $today)
            ->where('status', '!=', 'Dibatalkan')
            ->sum('qty');

        $confirmedCount = Booking::where('status', 'Dikonfirmasi')->count();
        $waitingCount = Booking::where('status', 'Menunggu')->count();
        $cancelledCount = Booking::where('status', 'Dibatalkan')->count();

        $confirmedRate = $totalBookings > 0
            ? (int) round(($confirmedCount / $totalBookings) * 100)
            : 0;
        $waitingRate = $totalBookings > 0
            ? (int) round(($waitingCount / $totalBookings) * 100)
            : 0;
        $cancelledRate = $totalBookings > 0
            ? max(0, 100 - $confirmedRate - $waitingRate)
            : 0;

        if ($range === 7) {
            $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
            $labels = [];
            $values = [];
            for ($i = 6; $i >= 0; $i--) {
                $d = $today->copy()->subDays($i);
                $labels[] = $dayNames[$d->dayOfWeek];
                $values[] = (int) Booking::whereDate('visit_date', $d)
                    ->where('status', '!=', 'Dibatalkan')
                    ->sum('qty');
            }
        } else {
            $labels = ['Mgg 1', 'Mgg 2', 'Mgg 3', 'Mgg 4'];
            $values = [];
            for ($w = 3; $w >= 0; $w--) {
                $end = $today->copy()->subDays($w * 7);
                $start = $end->copy()->subDays(6);
                $values[] = (int) Booking::whereBetween('visit_date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
                    ->where('status', '!=', 'Dibatalkan')
                    ->sum('qty');
            }
        }

        return response()->json([
            'stats' => [
                'totalBookings' => $totalBookings,
                'todayVisitors' => $todayVisitors,
                'confirmedRate' => $confirmedRate,
            ],
            'trend' => [
                'labels' => $labels,
                'values' => $values,
            ],
            'statusBreakdown' => [
                ['label' => 'Dikonfirmasi', 'value' => $confirmedRate, 'count' => $confirmedCount, 'color' => '#1B3B2B'],
                ['label' => 'Menunggu', 'value' => $waitingRate, 'count' => $waitingCount, 'color' => '#E8B923'],
                ['label' => 'Dibatalkan', 'value' => $cancelledRate, 'count' => $cancelledCount, 'color' => '#D9345B'],
            ],
        ]);
    }

    public function ticketTypes(): JsonResponse
    {
        $items = TicketType::orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (TicketType $t) => $t->toFrontendArray());

        return response()->json(['ticketTypes' => $items]);
    }

    public function storeTicketType(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'desc' => ['nullable', 'string', 'max:1000'],
            'subtitle' => ['nullable', 'string', 'max:150'],
            'price' => ['required', 'integer', 'min:0'],
            'active' => ['boolean'],
        ], [
            'name.required' => 'Nama tiket wajib diisi.',
            'price.required' => 'Harga wajib diisi.',
            'price.min' => 'Harga harus berupa angka 0 atau lebih.',
        ]);

        $baseSlug = Str::slug($validated['name']);
        $slug = $baseSlug ?: 'tiket';
        $i = 1;
        while (TicketType::where('slug', $slug)->exists()) {
            $slug = ($baseSlug ?: 'tiket').'-'.$i++;
        }

        $ribbon = strtoupper(Str::of($validated['name'])->replace('Tiket ', '')->trim()->limit(12, ''));
        $desc = trim((string) ($validated['desc'] ?? ''));

        $ticketType = TicketType::create([
            'slug' => $slug,
            'name' => trim($validated['name']),
            'ribbon_label' => $ribbon ?: 'TIKET',
            'subtitle' => $validated['subtitle'] ?? ($desc !== '' ? Str::limit($desc, 60) : 'Tiket kunjungan museum'),
            'short_desc' => $desc,
            'full_desc' => $desc,
            'price' => (int) $validated['price'],
            'active' => $validated['active'] ?? true,
            'image_pos' => 'center',
            'sort_order' => (TicketType::max('sort_order') ?? 0) + 1,
        ]);

        return response()->json([
            'ticketType' => $ticketType->toFrontendArray(),
        ], 201);
    }

    public function updateTicketType(Request $request, string $identifier): JsonResponse
    {
        $ticketType = ctype_digit($identifier)
            ? TicketType::where('id', (int) $identifier)->orWhere('slug', $identifier)->firstOrFail()
            : TicketType::where('slug', $identifier)->firstOrFail();

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'desc' => ['nullable', 'string', 'max:1000'],
            'subtitle' => ['nullable', 'string', 'max:150'],
            'price' => ['sometimes', 'required', 'integer', 'min:0'],
            'active' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('name', $validated)) {
            $ticketType->name = trim($validated['name']);
        }
        if (array_key_exists('desc', $validated)) {
            $desc = trim((string) ($validated['desc'] ?? ''));
            $ticketType->short_desc = $desc;
            if (!$ticketType->full_desc) {
                $ticketType->full_desc = $desc;
            }
        }
        if (array_key_exists('subtitle', $validated)) {
            $ticketType->subtitle = $validated['subtitle'];
        }
        if (array_key_exists('price', $validated)) {
            $ticketType->price = (int) $validated['price'];
        }
        if (array_key_exists('active', $validated)) {
            $ticketType->active = (bool) $validated['active'];
        }

        $ticketType->save();

        return response()->json([
            'ticketType' => $ticketType->toFrontendArray(),
        ]);
    }

    public function destroyTicketType(string $identifier): JsonResponse
    {
        $ticketType = ctype_digit($identifier)
            ? TicketType::where('id', (int) $identifier)->orWhere('slug', $identifier)->firstOrFail()
            : TicketType::where('slug', $identifier)->firstOrFail();

        $ticketType->delete();

        return response()->json(['message' => 'Tiket dihapus.']);
    }

    public function bookings(Request $request): JsonResponse
    {
        $query = Booking::query()->orderByDesc('id');

        if ($status = $request->query('status')) {
            if ($status !== 'Semua') {
                $query->where('status', $status);
            }
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $q = strtolower($search);
            $query->where(function ($builder) use ($q) {
                $builder->whereRaw('LOWER(visitor_name) like ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(code) like ?', ["%{$q}%"]);
            });
        }

        $bookings = $query->get()->map(fn (Booking $b) => $b->toAdminArray());

        return response()->json(['bookings' => $bookings]);
    }

    public function updateBookingStatus(Request $request, string $code): JsonResponse
    {
        $booking = Booking::where('code', $code)->firstOrFail();

        $validated = $request->validate([
            'status' => ['required', 'in:Dikonfirmasi,Menunggu,Dibatalkan'],
        ]);

        $booking->status = $validated['status'];
        $booking->save();

        return response()->json([
            'booking' => $booking->toAdminArray(),
        ]);
    }

    public function destroyBooking(string $code): JsonResponse
    {
        $booking = Booking::where('code', $code)->firstOrFail();
        $booking->delete();

        return response()->json(['message' => 'Data pemesanan dihapus.']);
    }

    public function scan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string'],
        ], [
            'code.required' => 'Masukkan kode booking terlebih dahulu.',
        ]);

        $code = strtoupper(trim($validated['code']));
        $booking = Booking::whereRaw('UPPER(code) = ?', [$code])->first();

        if (!$booking) {
            return response()->json([
                'ok' => false,
                'reason' => 'Kode tiket tidak ditemukan.',
            ], 404);
        }

        if ($booking->status !== 'Dikonfirmasi') {
            return response()->json([
                'ok' => false,
                'reason' => 'Pemesanan berstatus "'.$booking->status.'", belum dapat dipakai masuk.',
            ], 422);
        }

        if ($booking->used || $booking->scanned_qty >= $booking->qty) {
             return response()->json([
        'ok' => false,
        'reason' => 'Semua tiket dalam pemesanan ini sudah digunakan.',
            ], 422);
        }

        $booking->scanned_qty++;
        $booking->used = $booking->scanned_qty >= $booking->qty;

        if ($booking->used) {
            $booking->used_at = now();
        }

        $booking->save();

        return response()->json([
            'ok' => true,
            'booking' => $booking->toAdminArray(),
        ]);
    }

    public function announcements(): JsonResponse
    {
        $items = Announcement::orderByDesc('id')
            ->get()
            ->map(fn (Announcement $a) => $a->toFrontendArray());

        return response()->json(['announcements' => $items]);
    }

    public function storeAnnouncement(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:2000'],
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date'],
            'active' => ['boolean'],
        ], [
            'title.required' => 'Judul wajib diisi.',
            'body.required' => 'Isi pengumuman wajib diisi.',
        ]);

        $start = !empty($validated['start']) ? $validated['start'] : null;
        $end = !empty($validated['end']) ? $validated['end'] : null;
        if ($start && $end && $end < $start) {
            return response()->json([
                'message' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            ], 422);
        }

        $item = Announcement::create([
            'category' => $validated['category'],
            'title' => trim($validated['title']),
            'body' => trim($validated['body']),
            'start_date' => $start,
            'end_date' => $end,
            'active' => $validated['active'] ?? true,
        ]);

        return response()->json([
            'announcement' => $item->toFrontendArray(),
        ], 201);
    }

    public function updateAnnouncement(Request $request, Announcement $announcement): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['sometimes', 'required', 'string', 'max:60'],
            'title' => ['sometimes', 'required', 'string', 'max:160'],
            'body' => ['sometimes', 'required', 'string', 'max:2000'],
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date'],
            'active' => ['sometimes', 'boolean'],
        ]);

        $start = array_key_exists('start', $validated) ? ($validated['start'] ?: null) : $announcement->start_date?->format('Y-m-d');
        $end = array_key_exists('end', $validated) ? ($validated['end'] ?: null) : $announcement->end_date?->format('Y-m-d');
        if ($start && $end && $end < $start) {
            return response()->json([
                'message' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            ], 422);
        }

        if (array_key_exists('category', $validated)) {
            $announcement->category = $validated['category'];
        }
        if (array_key_exists('title', $validated)) {
            $announcement->title = trim($validated['title']);
        }
        if (array_key_exists('body', $validated)) {
            $announcement->body = trim($validated['body']);
        }
        if (array_key_exists('start', $validated)) {
            $announcement->start_date = $start;
        }
        if (array_key_exists('end', $validated)) {
            $announcement->end_date = $end;
        }
        if (array_key_exists('active', $validated)) {
            $announcement->active = (bool) $validated['active'];
        }

        $announcement->save();

        return response()->json([
            'announcement' => $announcement->toFrontendArray(),
        ]);
    }

    public function destroyAnnouncement(Announcement $announcement): JsonResponse
    {
        $announcement->delete();

        return response()->json(['message' => 'Informasi dihapus.']);
    }
}
