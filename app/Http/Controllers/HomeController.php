<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('home', [
            'resolvedCount' => Ticket::query()->where('status', 'resolved')->count(),
            'avgRating' => round((float) Ticket::query()->whereNotNull('rating')->avg('rating'), 1),
            'categoryCount' => Category::query()->where('is_active', true)->count(),
            'categories' => Category::query()->where('is_active', true)->orderBy('group')->orderBy('name')->take(8)->get(),
            'policies' => SlaPolicy::query()->get()->keyBy(fn (SlaPolicy $policy) => $policy->priority->value),
        ]);
    }
}
