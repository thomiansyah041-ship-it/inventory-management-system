<?php

namespace App\Http\Controllers;

use App\Models\Borrower;
use App\Http\Requests\StoreBorrowerRequest;
use App\Http\Requests\UpdateBorrowerRequest;
use Inertia\Inertia;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;

class BorrowerController extends Controller
{
    /**
     * Display a listing of borrowers with search and filtering.
     */
    public function index()
    {
        $borrowers = QueryBuilder::for(Borrower::class)
            ->allowedFilters([
                AllowedFilter::callback('search', function ($query, $value) {
                    $query->where(function ($q) use ($value) {
                        $q->where('name', 'like', "%{$value}%")
                          ->orWhere('npp', 'like', "%{$value}%")
                          ->orWhere('division', 'like', "%{$value}%")
                          ->orWhere('phone', 'like', "%{$value}%");
                    });
                }),
                AllowedFilter::exact('division'),
            ])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // Get unique divisions for filter dropdown
        $divisions = Borrower::select('division')
            ->distinct()
            ->orderBy('division')
            ->pluck('division')
            ->filter()
            ->values();

        return Inertia::render('Borrowers/Index', [
            'borrowers' => $borrowers,
            'divisions' => $divisions,
            'filters' => [
                'search' => request()->get('filter.search'),
                'division' => request()->get('filter.division'),
            ],
            'stats' => [
                'total_borrowers' => Borrower::count(),
                'total_divisions' => Borrower::distinct('division')->count('division'),
            ]
        ]);
    }

    /**
     * Show the form for creating a new borrower.
     */
    public function create()
    {
        // Since we're using a modal/sheet in Index.vue, redirect to index
        return redirect()->route('borrowers.index');
    }

    /**
     * Store a newly created borrower.
     */
    public function store(StoreBorrowerRequest $request)
    {
        Borrower::create($request->validated());

        return redirect()->back()->with('success', 'Borrower created successfully.');
    }

    /**
     * Display the specified borrower.
     */
    public function show(Borrower $borrower)
    {
        // Since we're using a modal/sheet in Index.vue, redirect to index
        return redirect()->route('borrowers.index');
    }

    /**
     * Show the form for editing the specified borrower.
     */
    public function edit(Borrower $borrower)
    {
        // Since we're using a modal/sheet in Index.vue, redirect to index
        return redirect()->route('borrowers.index');
    }

    /**
     * Update the specified borrower.
     */
    public function update(UpdateBorrowerRequest $request, Borrower $borrower)
    {
        $borrower->update($request->validated());

        return redirect()->back()->with('success', 'Borrower updated successfully.');
    }

    /**
     * Remove the specified borrower.
     */
    public function destroy(Borrower $borrower)
    {
        // TODO: Check if borrower has active loans before deletion
        // if ($borrower->loans()->where('status', 'active')->exists()) {
        //     return redirect()->back()->with('error', 'Cannot delete borrower with active loans.');
        // }

        $borrower->delete();

        return redirect()->back()->with('success', 'Borrower deleted successfully.');
    }
}
