<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    /**
     * Izinkan user untuk melakukan request ini.
     * Karena kita pakai Middleware Auth di Route, kita set true saja di sini.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi yang harus dipenuhi.
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|min:3|max:255',
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'required|exists:brands,id',
            'unit' => 'required|string|max:10',
            'description' => 'nullable|string|max:1000',
            'min_stock' => 'required|integer|min:0',
            'condition' => 'required|in:baik,rusak,maintenance,hilang',
            'asset_id' => 'nullable|string|unique:products,asset_id,' . ($this->route('product') ? $this->route('product')->id : 'NULL'),

            // Stock transaction fields
            'transaction_type' => 'nullable|in:in,out',
            'location_id' => 'nullable|exists:locations,id',
            'quantity' => 'nullable|integer|min:1',
            'borrower_id' => 'nullable|exists:borrowers,id|required_if:transaction_type,out',
            'notes' => 'nullable|string|max:500',
        ];
    }

    /**
     * Custom error messages untuk validasi.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Product name is required.',
            'name.min' => 'Product name must be at least 3 characters.',
            'category_id.required' => 'Please select a category.',
            'category_id.exists' => 'Selected category is invalid.',
            'brand_id.required' => 'Please select a brand.',
            'brand_id.exists' => 'Selected brand is invalid.',
            'unit.required' => 'Unit of measurement is required.',
            'min_stock.required' => 'Minimum stock is required.',
            'min_stock.min' => 'Minimum stock cannot be negative.',
            'condition.required' => 'Asset condition is required.',
            'condition.in' => 'Invalid condition selected.',
            'asset_id.unique' => 'Asset ID already exists.',

            // Stock transaction messages
            'transaction_type.in' => 'Transaction type must be either in or out.',
            'location_id.exists' => 'Selected location is invalid.',
            'quantity.min' => 'Quantity must be at least 1.',
            'borrower_id.exists' => 'Selected borrower is invalid.',
            'borrower_id.required_if' => 'Borrower is required for stock out transactions.',
            'notes.max' => 'Notes cannot exceed 500 characters.',
        ];
    }
}
