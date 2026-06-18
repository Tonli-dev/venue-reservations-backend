<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchemeElement extends Model
{
    use HasFactory;

    protected $fillable = [
        'scheme_version_id',
        'stable_key',
        'type',
        'label',
        'geometry',
        'style',
        'sort_order',
    ];

    protected $casts = [
        'geometry' => 'array',
        'style' => 'array',
    ];

    public function schemeVersion()
    {
        return $this->belongsTo(SchemeVersion::class);
    }
}
