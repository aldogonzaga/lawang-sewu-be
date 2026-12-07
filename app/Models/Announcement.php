<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $fillable = [
        'category',
        'title',
        'body',
        'start_date',
        'end_date',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'active' => 'boolean',
        ];
    }

    public function toFrontendArray(): array
    {
        return [
            'id' => $this->id,
            'category' => $this->category,
            'title' => $this->title,
            'body' => $this->body,
            'start' => $this->start_date ? Carbon::parse($this->start_date)->format('Y-m-d') : '',
            'end' => $this->end_date ? Carbon::parse($this->end_date)->format('Y-m-d') : '',
            'active' => $this->active,
        ];
    }
}

