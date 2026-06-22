<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::where('is_active', 1)->orderBy('sort_order', 'asc')->get();
        
        $query = Equipment::active();

        if ($request->has('category') && $request->category != '') {
            $query->where('category_id', $request->category);
        }

        if ($request->has('search') && $request->search != '') {
            $query->search($request->search);
        }

        $equipment = $query->paginate(9);

        return view('katalog.index', compact('equipment', 'categories'));
    }

    public function show($id)
    {
        $item = Equipment::with(['category', 'reviews.user'])->findOrFail($id);
        
        // Fetch recommendations from same category
        $recommendations = Equipment::active()
            ->where('category_id', $item->category_id)
            ->where('id', '!=', $item->id)
            ->limit(3)
            ->get();

        return view('katalog.show', compact('item', 'recommendations'));
    }
}
