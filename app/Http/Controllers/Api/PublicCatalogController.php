<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\TicketType;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class PublicCatalogController extends Controller
{
    public function ticketTypes(): JsonResponse
    {
        $types = TicketType::where('active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (TicketType $t) => $t->toFrontendArray());

        return response()->json(['ticketTypes' => $types]);
    }

    public function announcements(): JsonResponse
    {
        $today = Carbon::today()->format('Y-m-d');

        $items = Announcement::where('active', true)
            ->where(function ($q) use ($today) {
                $q->whereNull('start_date')->orWhere('start_date', '<=', $today);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $today);
            })
            ->latest('id')
            ->get()
            ->map(fn (Announcement $a) => $a->toFrontendArray());

        return response()->json(['announcements' => $items]);
    }
}

