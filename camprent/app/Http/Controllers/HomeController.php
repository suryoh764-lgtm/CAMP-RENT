<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::where('is_active', 1)->orderBy('sort_order', 'asc')->get();
        $featuredEquipment = Equipment::active()
            ->orderBy('avg_rating', 'desc')
            ->limit(4)
            ->get();

        return view('home', compact('categories', 'featuredEquipment'));
    }
}
