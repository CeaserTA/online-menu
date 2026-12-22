<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->ordered()
            ->whereHas('menuItems')
            ->with([
                'menuItems' => fn (HasMany $query) => $query->ordered(),
            ])
            ->get();

        return view('menu.index', [
            'categories' => $categories,
            'restaurant' => config('restaurant'),
        ]);
    }
}
