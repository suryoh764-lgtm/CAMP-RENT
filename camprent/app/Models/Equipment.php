<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Equipment extends Model
{
    use SoftDeletes;

    protected $table = 'equipment';
    protected $primaryKey = 'id';

    protected $fillable = [
        'category_id','uuid','sku','barcode','name','brand','description',
        'specifications','price_per_day','replacement_value','deposit_amount',
        'stock_total','stock_available','stock_reserved','stock_damaged',
        'condition_status','image_primary','images','avg_rating',
        'total_rentals','total_revenue','is_active','is_rentable','notes',
    ];

    protected $casts = [
        'specifications'  => 'array',
        'images'          => 'array',
        'price_per_day'   => 'decimal:2',
        'replacement_value'=> 'decimal:2',
        'deposit_amount'  => 'decimal:2',
        'avg_rating'      => 'decimal:2',
        'is_active'       => 'boolean',
        'is_rentable'     => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    // Helpers
    public function getFormattedPriceAttribute()
    {
        return 'Rp ' . number_format($this->price_per_day, 0, ',', '.');
    }

    public function getStockStatusAttribute()
    {
        if ($this->stock_available <= 0)  return 'habis';
        if ($this->stock_available <= 2)  return 'terbatas';
        return 'tersedia';
    }

    public function getImageUrlAttribute()
    {
        if ($this->image_primary && file_exists(public_path($this->image_primary))) {
            return asset($this->image_primary);
        }

        $fallbacks = [
            1 => 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?w=600&auto=format&fit=crop&q=80', // Tent
            2 => 'https://images.unsplash.com/photo-1515621061946-eff1c2a352bd?w=600&auto=format&fit=crop&q=80', // Sleeping Bag
            3 => 'https://images.unsplash.com/photo-1537225228614-56cc3556d7ed?w=600&auto=format&fit=crop&q=80', // Cooking Stove
            4 => 'https://images.unsplash.com/photo-1622560480605-d83c853bc5c3?w=600&auto=format&fit=crop&q=80', // Hiking Backpack/Carrier
            5 => 'https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?w=600&auto=format&fit=crop&q=80', // Hammock/Matras
            6 => 'https://images.unsplash.com/photo-1546948630-1149ea60dc86?w=600&auto=format&fit=crop&q=80', // Accessories (headlamp)
        ];

        return $fallbacks[$this->category_id] ?? 'https://images.unsplash.com/photo-1478131143081-80f7f84ca84d?w=600&auto=format&fit=crop&q=80';
    }

    public function getRatingStarsAttribute()
    {
        $rating = round($this->avg_rating * 2) / 2;
        $full   = floor($rating);
        $half   = ($rating - $full) >= 0.5 ? 1 : 0;
        $empty  = 5 - $full - $half;
        return str_repeat('★', $full) . str_repeat('½', $half) . str_repeat('☆', $empty);
    }

    public function getEmojiAttribute()
    {
        $map = [
            1 => '⛺', 2 => '🛌', 3 => '🔥', 4 => '🎒',
            5 => '🛏️', 6 => '🔦',
        ];
        return $map[$this->category_id] ?? '🏕️';
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', 1)->where('is_rentable', 1);
    }

    public function scopeAvailable($query)
    {
        return $query->active()->where('stock_available', '>', 0);
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $categoryId ? $query->where('category_id', $categoryId) : $query;
    }

    public function scopeSearch($query, $term)
    {
        return $term ? $query->where(function($q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
              ->orWhere('brand', 'like', "%{$term}%")
              ->orWhere('description', 'like', "%{$term}%");
        }) : $query;
    }
}
