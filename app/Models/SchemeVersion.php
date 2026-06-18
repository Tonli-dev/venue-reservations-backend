<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchemeVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'scheme_template_id',
        'copied_from_version_id',
        'version_number',
        'name',
        'status',
        'canvas_width',
        'canvas_height',
        'renderer_type',
        'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    public function template()
    {
        return $this->belongsTo(SchemeTemplate::class, 'scheme_template_id');
    }

    public function copiedFromVersion()
    {
        return $this->belongsTo(SchemeVersion::class, 'copied_from_version_id');
    }

    public function zones()
    {
        return $this->hasMany(SchemeZone::class)->orderBy('sort_order');
    }

    public function items()
    {
        return $this->hasMany(SchemeItem::class);
    }

    public function elements()
    {
        return $this->hasMany(SchemeElement::class)->orderBy('sort_order');
    }
}
