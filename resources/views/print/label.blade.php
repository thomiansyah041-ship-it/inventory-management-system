<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Label {{ $product->sku }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        @media print {
            @page {
                size: 50mm 30mm;
                margin: 0;
            }
            body {
                margin: 0;
                padding: 0;
            }
            .no-print {
                display: none;
            }
        }

        body {
            font-family: 'Arial', sans-serif;
            background: #f5f5f5;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .label-wrapper {
            background: white;
            border: 2px dashed #ccc;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            max-width: 400px;
            width: 100%;
        }

        .label-container {
            width: 50mm;
            height: 30mm;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            border: 1px solid #e5e5e5;
            background: white;
            margin: 0 auto;
            position: relative;
            padding: 4px;
        }

        .product-name {
            font-size: 8px;
            font-weight: 600;
            color: #333;
            line-height: 1.2;
            margin-bottom: 2px;
            width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            text-transform: uppercase;
        }

        .qr-code {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 2px 0;
        }

        .qr-code svg {
            width: 60px !important;
            height: 60px !important;
            max-width: 100% !important;
            max-height: 100% !important;
        }

        .product-sku {
            font-family: 'Courier New', monospace;
            font-weight: bold;
            font-size: 7px;
            color: #666;
            margin-top: 2px;
            letter-spacing: 0.5px;
        }

        .brand-category {
            font-size: 6px;
            color: #888;
            margin-top: 1px;
            text-transform: uppercase;
        }

        /* Preview controls */
        .controls {
            text-align: center;
            margin-bottom: 20px;
        }

        .btn {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            margin: 0 5px;
            font-size: 14px;
            transition: background 0.2s;
        }

        .btn:hover {
            background: #2563eb;
        }

        .btn-secondary {
            background: #6b7280;
        }

        .btn-secondary:hover {
            background: #4b5563;
        }

        /* Responsive adjustments */
        @media (max-width: 480px) {
            .label-wrapper {
                padding: 15px;
                margin: 10px;
            }

            .label-container {
                transform: scale(1.5);
                margin: 30px auto;
            }
        }

        @media (min-width: 768px) {
            .label-container {
                transform: scale(2);
                margin: 40px auto;
            }
        }

        /* Print-specific styles */
        @media print {
            body {
                background: white;
                padding: 0;
                min-height: auto;
            }

            .label-wrapper {
                border: none;
                box-shadow: none;
                padding: 0;
                background: transparent;
                max-width: none;
            }

            .label-container {
                transform: none;
                margin: 0;
                border: none;
                width: 50mm;
                height: 30mm;
            }

            .qr-code svg {
                width: 20mm !important;
                height: 20mm !important;
            }

            .product-name {
                font-size: 2.5mm;
            }

            .product-sku {
                font-size: 2mm;
            }

            .brand-category {
                font-size: 1.8mm;
            }
        }
    </style>
</head>
<body>
    <div class="controls no-print">
        <button class="btn" onclick="window.print()">🖨️ Print Label</button>
        <button class="btn btn-secondary" onclick="window.close()">❌ Close</button>
    </div>

    <div class="label-wrapper">
        <div class="label-container">
            <div class="product-name">{{ Str::limit($product->name, 25) }}</div>

            <div class="qr-code">
                {!! $qrCode !!}
            </div>

            <div class="product-sku">{{ $product->sku }}</div>

            @if($product->brand || $product->category)
                <div class="brand-category">
                    @if($product->brand){{ $product->brand->name }}@endif
                    @if($product->brand && $product->category) | @endif
                    @if($product->category){{ $product->category->name }}@endif
                </div>
            @endif
        </div>
    </div>

    <script>
        // Auto-focus for better UX
        window.addEventListener('load', function() {
            // Optional: Auto-print after 1 second
            // setTimeout(() => window.print(), 1000);
        });

        // Handle print dialog
        window.addEventListener('beforeprint', function() {
            document.body.style.background = 'white';
        });

        window.addEventListener('afterprint', function() {
            document.body.style.background = '#f5f5f5';
        });
    </script>
</body>
</html>
