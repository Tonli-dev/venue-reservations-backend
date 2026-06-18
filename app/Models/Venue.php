<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Venue extends Model
{
    use HasFactory;

    protected $fillable = ['organization_id', 'name', 'slug', 'timezone'];

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }

    public function schemeTemplates()
    {
        return $this->hasMany(SchemeTemplate::class);
    }

    public function schemeRules()
    {
        return $this->hasMany(VenueSchemeRule::class);
    }
}
