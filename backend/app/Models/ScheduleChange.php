<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleChange extends Model
{
    public $timestamps = false;

    protected $table = 'schedule_changes';

    protected $fillable = [
        'schedule_id',
        'room_id',
        'aksi',
        'data_sebelum',
        'data_sesudah',
        'admin_id',
        'created_at',
    ];

    protected $casts = [
        'data_sebelum' => 'array',
        'data_sesudah' => 'array',
        'created_at' => 'datetime',
    ];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class, 'schedule_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(AdminAccount::class, 'admin_id');
    }
}
