<?php

use App\Models\User;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use App\Models\Inventory;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;

// Helper setup sebelum tiap test
beforeEach(function () {
    // Pastikan Roles ada (karena RefreshDatabase akan menghapusnya)
    // Kita pakai manual insert biar cepat & konsisten dengan seeder kita
    DB::table('roles')->insertOrIgnore([
        ['name' => 'admin', 'guard_name' => 'web'],
        ['name' => 'staff', 'guard_name' => 'web'],
    ]);

    $this->admin = User::factory()->create();
    DB::table('model_has_roles')->insert([
        'role_id' => DB::table('roles')->where('name', 'admin')->value('id'),
        'model_type' => User::class,
        'model_id' => $this->admin->id
    ]);

    $this->staff = User::factory()->create();
    DB::table('model_has_roles')->insert([
        'role_id' => DB::table('roles')->where('name', 'staff')->value('id'),
        'model_type' => User::class,
        'model_id' => $this->staff->id
    ]);
});

test('system auto-generates SKU correctly', function () {
    $brand = Brand::create(['name' => 'Sony', 'code' => 'SNY']);
    $category = Category::create(['name' => 'Electronics', 'code' => 'ELK', 'type' => 'asset']);

    // Admin create product tanpa input SKU
    $response = $this->actingAs($this->admin)->post(route('products.store'), [
        'name' => 'PlayStation 5',
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'unit' => 'Unit',
        'min_stock' => 5,
        // sku kosong
    ]);

    $response->assertRedirect();
    
    // Expect: ELK-SNY-001
    $this->assertDatabaseHas('products', [
        'name' => 'PlayStation 5',
        'sku' => 'ELK-SNY-001'
    ]);

    // Tambah produk kedua, harusnya 002
    Product::create([
        'name' => 'Headset',
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'unit' => 'Pcs'
    ]);

    $this->assertDatabaseHas('products', [
        'sku' => 'ELK-SNY-002'
    ]);
});

test('staff can perform stock in transaction', function () {
    // Setup Data
    $brand = Brand::create(['name' => 'Generic', 'code' => 'GEN']);
    $category = Category::create(['name' => 'General', 'code' => 'GN', 'type' => 'consumable']);
    $location = Location::create(['name' => 'Gudang A', 'code' => 'WH1']);
    $product = Product::create([
        'name' => 'Kabel',
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'unit' => 'm'
    ]); // SKU: GN-GEN-001

    // Staff Login & Transaksi IN
    $response = $this->actingAs($this->staff)->post(route('transactions.store'), [
        'type' => 'in',
        'product_id' => $product->id,
        'location_id' => $location->id,
        'quantity' => 10,
        'note' => 'Restock awal'
    ]);

    $response->assertSessionHasNoErrors();
    
    // Cek Inventory bertambah
    $this->assertDatabaseHas('inventories', [
        'product_id' => $product->id,
        'location_id' => $location->id,
        'quantity' => 10
    ]);

    // Cek Log Mutasi
    $this->assertDatabaseHas('stock_mutations', [
        'type' => 'in',
        'quantity' => 10,
        'user_id' => $this->staff->id
    ]);
});

test('staff cannot stock out more than available quantity', function () {
    $brand = Brand::create(['name' => 'Test', 'code' => 'TST']);
    $category = Category::create(['name' => 'Test', 'code' => 'TST', 'type' => 'consumable']);
    $location = Location::create(['name' => 'Rak B', 'code' => 'RKB']);
    $product = Product::create([
        'name' => 'Baut',
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'unit' => 'Pcs'
    ]);

    // Awal stok 5
    Inventory::create([
        'product_id' => $product->id,
        'location_id' => $location->id,
        'quantity' => 5
    ]);

    // Coba keluar 10
    $response = $this->actingAs($this->staff)->post(route('transactions.store'), [
        'type' => 'out',
        'product_id' => $product->id,
        'location_id' => $location->id,
        'quantity' => 10,
        'receiver' => 'Budi'
    ]);

    // Harus error (Redirect back with error)
    $response->assertSessionHasErrors(['error']); // Controller catch exception & return 'error' bag

    // Stok harus tetap 5 (tidak berkurang)
    $this->assertDatabaseHas('inventories', [
        'product_id' => $product->id,
        'quantity' => 5
    ]);
});

test('staff cannot delete master data', function () {
    $brand = Brand::create(['name' => 'Protected', 'code' => 'PRO']);

    // Staff coba delete brand
    $response = $this->actingAs($this->staff)->delete(route('brands.destroy', $brand->id));

    // Harus Forbidden (403)
    $response->assertForbidden();

    // Data masih ada
    $this->assertDatabaseHas('brands', ['id' => $brand->id, 'deleted_at' => null]);
});
