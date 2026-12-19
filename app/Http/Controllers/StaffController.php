<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Http\Requests\StoreStaffRequest;
use App\Http\Requests\UpdateStaffRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;

class StaffController extends Controller
{
    /**
     * Display a listing of staff members.
     */
    public function index()
    {
        // Ensure only admins can access
        abort_unless(Auth::user()->hasRole('admin'), 403, 'Access denied. Admin only.');

        $staff = QueryBuilder::for(User::class)
            ->allowedFilters([
                AllowedFilter::callback('search', function ($query, $value) {
                    $query->where(function ($q) use ($value) {
                        $q->where('name', 'like', "%{$value}%")
                          ->orWhere('email', 'like', "%{$value}%");
                    });
                }),
                AllowedFilter::exact('role'),
                AllowedFilter::callback('status', function ($query, $value) {
                    if ($value === 'active') {
                        $query->where('is_active', true);
                    } elseif ($value === 'inactive') {
                        $query->where('is_active', false);
                    }
                }),
            ])
            ->whereIn('role', ['staff', 'admin'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Staff/Index', [
            'staff' => $staff,
            'filters' => [
                'search' => request()->get('filter.search'),
                'role' => request()->get('filter.role'),
                'status' => request()->get('filter.status'),
            ],
            'stats' => [
                'total_staff' => User::whereIn('role', ['staff', 'admin'])->count(),
                'active_staff' => User::whereIn('role', ['staff', 'admin'])->where('is_active', true)->count(),
                'admin_count' => User::where('role', 'admin')->count(),
            ]
        ]);
    }

    /**
     * Show the form for creating a new staff member.
     */
    public function create()
    {
        // Since we're using a modal/sheet in Index.vue, redirect to index
        return redirect()->route('staff.index');
    }

    /**
     * Display the specified staff member.
     */
    public function show(User $staff)
    {
        // Since we're using a modal/sheet in Index.vue, redirect to index
        return redirect()->route('staff.index');
    }

    /**
     * Show the form for editing the specified staff member.
     */
    public function edit(User $staff)
    {
        // Since we're using a modal/sheet in Index.vue, redirect to index
        return redirect()->route('staff.index');
    }

    /**
     * Store a newly created staff member.
     */
    public function store(StoreStaffRequest $request)
    {
        $validated = $request->validated();

        // Generate a secure password if not provided
        if (empty($validated['password'])) {
            $validated['password'] = Str::random(12);
        }

        $staff = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'is_active' => $validated['is_active'] ?? true,
            'email_verified_at' => now(), // Auto-verify admin created accounts
        ]);

        // Log the activity
        activity()
            ->performedOn($staff)
            ->causedBy(Auth::user())
            ->log('Created new staff member');

        return redirect()->back()->with([
            'success' => 'Staff member created successfully.',
            'generated_password' => empty($request->password) ? $validated['password'] : null
        ]);
    }

    /**
     * Update the specified staff member.
     */
    public function update(UpdateStaffRequest $request, User $staff)
    {
        $validated = $request->validated();

        // Prevent self-role modification
        if ($staff->id === Auth::id() && $validated['role'] !== $staff->role) {
            return redirect()->back()->with('error', 'You cannot change your own role.');
        }

        // Prevent deactivating the last admin
        if ($staff->role === 'admin' && !($validated['is_active'] ?? true)) {
            $adminCount = User::where('role', 'admin')->where('is_active', true)->count();
            if ($adminCount <= 1) {
                return redirect()->back()->with('error', 'Cannot deactivate the last active admin.');
            }
        }

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'is_active' => $validated['is_active'] ?? true,
        ];

        // Only update password if provided
        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $staff->update($updateData);

        // Log the activity
        activity()
            ->performedOn($staff)
            ->causedBy(Auth::user())
            ->log('Updated staff member');

        return redirect()->back()->with('success', 'Staff member updated successfully.');
    }

    /**
     * Remove the specified staff member.
     */
    public function destroy(User $staff)
    {
        // Ensure only admins can delete
        abort_unless(Auth::user()->hasRole('admin'), 403);

        // Prevent self-deletion
        if ($staff->id === Auth::id()) {
            return redirect()->back()->with('error', 'You cannot delete your own account.');
        }

        // Prevent deleting the last admin
        if ($staff->role === 'admin') {
            $adminCount = User::where('role', 'admin')->count();
            if ($adminCount <= 1) {
                return redirect()->back()->with('error', 'Cannot delete the last admin account.');
            }
        }

        // Log the activity before deletion
        activity()
            ->performedOn($staff)
            ->causedBy(Auth::user())
            ->log('Deleted staff member');

        $staff->delete();

        return redirect()->back()->with('success', 'Staff member deleted successfully.');
    }

    /**
     * Reset password for staff member.
     */
    public function resetPassword(User $staff)
    {
        abort_unless(Auth::user()->hasRole('admin'), 403);

        $newPassword = Str::random(12);

        $staff->update([
            'password' => Hash::make($newPassword),
        ]);

        // Log the activity
        activity()
            ->performedOn($staff)
            ->causedBy(Auth::user())
            ->log('Reset password for staff member');

        return redirect()->back()->with([
            'success' => 'Password reset successfully.',
            'new_password' => $newPassword
        ]);
    }

    /**
     * Toggle staff member status.
     */
    public function toggleStatus(User $staff)
    {
        abort_unless(Auth::user()->hasRole('admin'), 403);

        // Prevent self-deactivation
        if ($staff->id === Auth::id()) {
            return redirect()->back()->with('error', 'You cannot deactivate your own account.');
        }

        // Prevent deactivating the last admin
        if ($staff->role === 'admin' && $staff->is_active) {
            $activeAdminCount = User::where('role', 'admin')->where('is_active', true)->count();
            if ($activeAdminCount <= 1) {
                return redirect()->back()->with('error', 'Cannot deactivate the last active admin.');
            }
        }

        $staff->update([
            'is_active' => !$staff->is_active
        ]);

        $status = $staff->is_active ? 'activated' : 'deactivated';

        // Log the activity
        activity()
            ->performedOn($staff)
            ->causedBy(Auth::user())
            ->log("Staff member {$status}");

        return redirect()->back()->with('success', "Staff member {$status} successfully.");
    }
}
