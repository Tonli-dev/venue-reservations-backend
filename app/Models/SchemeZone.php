<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchemeZone extends Model
{
    use HasFactory;

    protected $fillable = ['scheme_version_id', 'name', 'color', 'sort_order', 'description'];

    public function schemeVersion()
    {
        return $this->belongsTo(SchemeVersion::class);
    }

    public function items()
    {
        return $this->hasMany(SchemeItem::class);
    }
}
