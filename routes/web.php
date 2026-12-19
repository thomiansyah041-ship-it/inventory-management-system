<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductLabelController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\BorrowerController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\Settings\ProfileController as SettingsProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Illuminate\Support\Facades\File;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::get('/', fn () => redirect()->route('login'));

/*
|--------------------------------------------------------------------------
| Protected Routes (Must be Logged In)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    /**
     * MASTER DATA - Mixed Permissions
     */
    // Admin Only - Full CRUD + Staff Management
    Route::middleware(['role:admin'])->group(function () {
        // Staff Management (Admin Only)
        Route::resource('staff', StaffController::class);
        Route::post('/staff/{staff}/reset-password', [StaffController::class, 'resetPassword'])->name('staff.reset-password');
        Route::post('/staff/{staff}/toggle-status', [StaffController::class, 'toggleStatus'])->name('staff.toggle-status');

        // Delete operations (Admin Only)
        Route::delete('/brands/{brand}', [BrandController::class, 'destroy'])->name('brands.destroy');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
        Route::delete('/locations/{location}', [LocationController::class, 'destroy'])->name('locations.destroy');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
        Route::delete('/borrowers/{borrower}', [BorrowerController::class, 'destroy'])->name('borrowers.destroy');
    });

    // Staff & Admin - CRUD except delete
    Route::middleware(['role:admin|staff'])->group(function () {
        // Brands
        Route::get('/brands', [BrandController::class, 'index'])->name('brands.index');
        Route::post('/brands', [BrandController::class, 'store'])->name('brands.store');
        Route::get('/brands/create', [BrandController::class, 'create'])->name('brands.create');
        Route::get('/brands/{brand}', [BrandController::class, 'show'])->name('brands.show');
        Route::get('/brands/{brand}/edit', [BrandController::class, 'edit'])->name('brands.edit');
        Route::put('/brands/{brand}', [BrandController::class, 'update'])->name('brands.update');
        Route::patch('/brands/{brand}', [BrandController::class, 'update']);

        // Categories
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
        Route::get('/categories/{category}', [CategoryController::class, 'show'])->name('categories.show');
        Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::patch('/categories/{category}', [CategoryController::class, 'update']);

        // Locations
        Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
        Route::post('/locations', [LocationController::class, 'store'])->name('locations.store');
        Route::get('/locations/create', [LocationController::class, 'create'])->name('locations.create');
        Route::get('/locations/{location}', [LocationController::class, 'show'])->name('locations.show');
        Route::get('/locations/{location}/edit', [LocationController::class, 'edit'])->name('locations.edit');
        Route::put('/locations/{location}', [LocationController::class, 'update'])->name('locations.update');
        Route::patch('/locations/{location}', [LocationController::class, 'update']);

        // Products
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::post('/products/change-condition', [ProductController::class, 'changeCondition'])->name('products.change-condition');
        Route::post('/products/adjust-condition-quantity', [ProductController::class, 'adjustConditionQuantity'])->name('products.adjust-condition-quantity');
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::patch('/products/{product}', [ProductController::class, 'update']);

        // Borrowers
        Route::get('/borrowers', [BorrowerController::class, 'index'])->name('borrowers.index');
        Route::post('/borrowers', [BorrowerController::class, 'store'])->name('borrowers.store');
        Route::get('/borrowers/create', [BorrowerController::class, 'create'])->name('borrowers.create');
        Route::get('/borrowers/{borrower}', [BorrowerController::class, 'show'])->name('borrowers.show');
        Route::get('/borrowers/{borrower}/edit', [BorrowerController::class, 'edit'])->name('borrowers.edit');
        Route::put('/borrowers/{borrower}', [BorrowerController::class, 'update'])->name('borrowers.update');
        Route::patch('/borrowers/{borrower}', [BorrowerController::class, 'update']);

        // QR Code lookup for products
        Route::get('/api/product-code/{code}', [ProductController::class, 'getProductByCode'])->name('api.product.code');

        // Loans
        Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
        Route::post('/loans', [LoanController::class, 'store'])->name('loans.store');
        Route::put('/loans/{loan}/return', [LoanController::class, 'return'])->name('loans.return');
        Route::delete('/loans/{loan}', [LoanController::class, 'destroy'])->name('loans.destroy');
    });

    /**
     * LABELING & QR
     */
    Route::get('/products/{product}/label', [ProductLabelController::class, 'show'])
        ->name('products.label');

    /**
     * INVENTORY TRANSACTIONS (Staff & Admin)
     */
    Route::middleware(['role:admin|staff'])->group(function () {
        Route::get('/api/product-lookup/{sku}', [TransactionController::class, 'getProductBySku'])->name('api.product.lookup');
        Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    });

    /**
     * REPORTS
     */
    Route::get('/reports/mutations', [ReportController::class, 'mutations'])->name('reports.mutations');
    Route::get('/reports/mutations/export', [ReportController::class, 'exportMutations'])->name('reports.mutations.export');

    /**
     * PROFILE MANAGEMENT
     */
    Route::controller(SettingsProfileController::class)->group(function () {
        Route::get('/profile', 'edit')->name('profile.edit');
        Route::patch('/profile', 'update')->name('profile.update');
        Route::delete('/profile', 'destroy')->name('profile.destroy');
    });

    /**
     * SETTINGS
     */
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', function () {
            return Inertia::render('settings/Index');
        })->name('index');

        Route::get('/profile', function () {
            return Inertia::render('settings/Profile');
        })->name('profile');

        Route::put('/profile', function (Request $request) {
            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users,email,' . $request->user()->id,
                'bio' => 'nullable|string|max:500',
            ]);

            $request->user()->update([
                'name' => $request->name,
                'email' => $request->email,
            ]);

            return back()->with('success', 'Profile updated successfully.');
        })->name('profile.update');

        Route::get('/password', function () {
            return Inertia::render('settings/Password');
        })->name('password');

        Route::put('/password', function (Request $request) {
            $request->validate([
                'current_password' => 'required|current_password',
                'password' => 'required|min:8|confirmed',
            ]);

            $request->user()->update([
                'password' => Hash::make($request->password),
            ]);

            return back()->with('success', 'Password updated successfully.');
        })->name('password.update');
    });
});

/*
|--------------------------------------------------------------------------
| Authentication Routes (Breeze)
|--------------------------------------------------------------------------
*/
// Menggunakan pengecekan agar tidak error jika file hilang
if (File::exists(__DIR__.'/auth.php')) {
    require __DIR__.'/auth.php';
require __DIR__.'/debug.php';
}
