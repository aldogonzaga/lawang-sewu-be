<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketType extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'ribbon_label',
        'subtitle',
        'short_desc',
        'full_desc',
        'price',
        'active',
        'image_pos',
        'sort_order',
        'scanned_qty',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'active' => 'boolean',
            'sort_order' => 'integer',
            'scanned_qty' => 'integer',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function toFrontendArray(): array
    {
        return [
            'id' => $this->slug,
            'dbId' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'ribbonLabel' => $this->ribbon_label,
            'subtitle' => $this->subtitle ?? '',
            'price' => $this->price,
            'shortDesc' => $this->short_desc ?? '',
            'fullDesc' => $this->full_desc ?? ($this->short_desc ?? ''),
            'desc' => $this->short_desc ?? '',
            'active' => $this->active,
            'pos' => $this->image_pos ?? 'center',
        ];
    }
}

