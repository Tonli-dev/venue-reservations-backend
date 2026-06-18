<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = ['table_id', 'scheme_item_id', 'event_id', 'reserved_by', 'is_temporary'];

    public function table()
    {
        return $this->belongsTo(Table::class);
    }

    public function schemeItem()
    {
        return $this->belongsTo(SchemeItem::class);
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}
