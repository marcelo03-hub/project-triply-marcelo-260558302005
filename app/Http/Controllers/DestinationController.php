<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DestinationController extends Controller
{
    /**
     * Display a listing of destinations.
     */
    public function index(Request $request): View
    {
        $query = Destination::query();

        if ($request->filled('wilayah') && $request->wilayah !== 'all') {
            $query->where('wilayah', $request->wilayah);
        }

        if ($request->filled('kategori') && $request->kategori !== 'all') {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('q')) {
            $searchTerm = $request->input('q');
            $query->where(function ($q) use ($searchTerm) {
                $q->where('nama', 'like', "%{$searchTerm}%")
                    ->orWhere('lokasi', 'like', "%{$searchTerm}%")
                    ->orWhere('deskripsi', 'like', "%{$searchTerm}%")
                    ->orWhere('highlight', 'like', "%{$searchTerm}%");
            });
        }

        $destinations = $query->orderByDesc('is_popular')->orderBy('nama')->paginate(12)->withQueryString();

        $aggregates = Destination::selectRaw(
            "COUNT(*) as total, SUM(CASE WHEN wilayah = 'domestik' THEN 1 ELSE 0 END) as domestik, SUM(CASE WHEN wilayah = 'internasional' THEN 1 ELSE 0 END) as internasional"
        )->first();

        $stats = [
            'total' => (int) ($aggregates->total ?? 0),
            'domestik' => (int) ($aggregates->domestik ?? 0),
            'internasional' => (int) ($aggregates->internasional ?? 0),
        ];

        $favoriteIds = Auth::check()
            ? Auth::user()->favorites()->pluck('destination_id')->all()
            : [];

        return view('destinations.index', compact('destinations', 'stats', 'favoriteIds'));
    }

    /**
     * Display the specified destination detail.
     */
    public function show(Destination $destination): View
    {
        $relatedDestinations = Destination::where('id', '!=', $destination->id)
            ->where(function ($q) use ($destination) {
                $q->where('wilayah', $destination->wilayah)
                    ->orWhere('kategori', $destination->kategori);
            })
            ->inRandomOrder()
            ->limit(3)
            ->get();

        $isFavorited = Auth::check()
            ? $destination->isFavoritedBy(Auth::user())
            : false;

        return view('destinations.show', compact('destination', 'relatedDestinations', 'isFavorited'));
    }
}
