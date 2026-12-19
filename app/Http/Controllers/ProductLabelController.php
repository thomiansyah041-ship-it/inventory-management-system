<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\QrCodeService;
use Illuminate\Http\Request;

class ProductLabelController extends Controller
{
    public function __construct(
        private QrCodeService $qrCodeService
    ) {}

    public function show(Product $product)
    {
        // Generate QR Code using our custom service
        $qrCode = $this->qrCodeService->generateProductQr($product->sku, 200);

        return view('print.label', [
            'product' => $product,
            'qrCode' => $qrCode
        ]);
    }
}
