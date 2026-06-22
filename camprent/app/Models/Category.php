<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $table = 'categories';

    protected $fillable = ['slug','name','description','icon','image','sort_order','is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function equipment()
    {
        return $this->hasMany(Equipment::class);
    }

    public function activeEquipment()
    {
        return $this->hasMany(Equipment::class)->where('is_active', 1);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', 1)->orderBy('sort_order');
    }
}
