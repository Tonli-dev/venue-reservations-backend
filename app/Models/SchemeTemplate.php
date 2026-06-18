<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchemeTemplate extends Model
{
    use HasFactory;

    protected $fillable = ['venue_id', 'name', 'slug', 'description'];

    public function venue()
    {
        return $this->belongsTo(Venue::class);
    }

    public function versions()
    {
        return $this->hasMany(SchemeVersion::class);
    }
}
