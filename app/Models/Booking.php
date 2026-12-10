<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    protected $fillable = [
        'code',
        'user_id',
        'ticket_type_id',
        'visitor_name',
        'ticket_name',
        'variant',
        'museum',
        'visit_date',
        'visit_time',
        'qty',
        'unit_price',
        'total_price',
        'payment_method',
        'status',
        'used',
        'used_at',
        'scanned_qty',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date:Y-m-d',
            'qty' => 'integer',
            'unit_price' => 'integer',
            'total_price' => 'integer',
            'used' => 'boolean',
            'used_at' => 'datetime',
            'scanned_qty' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(TicketType::class);
    }

    public function formatIndonesianDate(): string
    {
        if (!$this->visit_date) {
            return '-';
        }
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $d = Carbon::parse($this->visit_date);

        return $d->day.' '.($months[$d->month] ?? $d->format('F')).' '.$d->year;
    }

    public function visitorStatus(): string
    {
        if ($this->status === 'Dibatalkan') {
            return 'Batal';
        }
        if ($this->status === 'Menunggu') {
            return 'Menunggu';
        }
        if ($this->used) {
            return 'Used';
        }
        if ($this->visit_date && Carbon::parse($this->visit_date)->lt(Carbon::today())) {
            return 'Expired';
        }

        return 'Unused';
    }

    public function toVisitorArray(): array
    {
        $visitorStatus = $this->visitorStatus();

        return [
            'id' => $this->id,
            'code' => $this->code,
            'museum' => $this->museum,
            'date' => $this->formatIndonesianDate(),
            'isoDate' => $this->visit_date ? Carbon::parse($this->visit_date)->format('Y-m-d') : null,
            'time' => $this->visit_time,
            'status' => $visitorStatus,
            'bookingStatus' => $this->status,
            'price' => $this->total_price,
            'variant' => $this->variant,
            'ticketName' => $this->ticket_name,
            'qty' => $this->qty,
            'scanned_qty' => $this->scanned_qty,
            'remaining_qty' => max(0, $this->qty - $this->scanned_qty),
            'paymentMethod' => $this->payment_method,
            'used' => $this->used,
            'locked' => $this->used || in_array($visitorStatus, ['Used', 'Expired', 'Batal'], true),
        ];
    }

    public function toAdminArray(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->visitor_name,
            'date' => $this->visit_date ? Carbon::parse($this->visit_date)->format('Y-m-d') : '',
            'qty' => $this->qty,
            'scanned_qty' => $this->scanned_qty,
            'remaining_qty' => max(0, $this->qty - $this->scanned_qty),
            'status' => $this->status,
            'ticket' => $this->ticket_name,
            'variant' => $this->variant,
            'time' => $this->visit_time,
            'price' => $this->total_price,
            'paymentMethod' => $this->payment_method,
            'used' => $this->used,
            'usedAt' => $this->used_at?->toISOString(),
        ];
    }
}

