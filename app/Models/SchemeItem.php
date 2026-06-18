<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchemeItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'scheme_version_id',
        'scheme_zone_id',
        'legacy_table_id',
        'stable_key',
        'label',
        'type',
        'capacity',
        'is_reservable',
        'is_active',
        'geometry',
        'style',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'is_reservable' => 'boolean',
        'is_active' => 'boolean',
        'geometry' => 'array',
        'style' => 'array',
    ];

    public function schemeVersion()
    {
        return $this->belongsTo(SchemeVersion::class);
    }

    public function zone()
    {
        return $this->belongsTo(SchemeZone::class, 'scheme_zone_id');
    }

    public function legacyTable()
    {
        return $this->belongsTo(Table::class, 'legacy_table_id');
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }
}
