<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VenueSchemeRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'venue_id',
        'scheme_version_id',
        'name',
        'start_month',
        'start_day',
        'end_month',
        'end_day',
        'priority',
    ];

    public function venue()
    {
        return $this->belongsTo(Venue::class);
    }

    public function schemeVersion()
    {
        return $this->belongsTo(SchemeVersion::class);
    }

    public function matchesDate(CarbonInterface $date): bool
    {
        $value = ((int) $date->format('m')) * 100 + (int) $date->format('d');
        $start = $this->start_month * 100 + $this->start_day;
        $end = $this->end_month * 100 + $this->end_day;

        if ($start <= $end) {
            return $value >= $start && $value <= $end;
        }

        return $value >= $start || $value <= $end;
    }
}
