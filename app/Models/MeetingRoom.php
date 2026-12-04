<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MeetingRoom extends Model
{
    use SoftDeletes;

    protected $table = 'meeting_rooms';

    protected $fillable = [
        'code',
        'name',
        'capacity',
        'location',
        'equipments',
        'is_active',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'is_active' => 'boolean',
    ];

    public function bookings(): HasMany
    {
        return $this->hasMany(RoomBooking::class, 'meeting_room_id');
    }
}
