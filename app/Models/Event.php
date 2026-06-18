<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Event extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'date', 'venue_id', 'scheme_version_id'];

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function venue()
    {
        return $this->belongsTo(Venue::class);
    }

    public function schemeVersion()
    {
        return $this->belongsTo(SchemeVersion::class);
    }

    /* Scopes */
    //filters
    public function scopeWhereName($query, $name)
    {
        return $query->where('name', 'like', '%' . $name . '%');
    }

    //sorts
    public function scopeOrderByName($query, $direction)
    {
        return $query->orderBy('name', $direction);
    }
    public function scopeOrderByDate($query, $direction)
    {
        return $query->orderBy('date', $direction);
    }

    /* Attributes */
    protected function imageUrl(): Attribute
    {
        return Attribute::make(
            get: fn($value, $attributes) => $this->image_path ? url("api/event-images/{$this->image_path}") : "",
        );
    }
}
