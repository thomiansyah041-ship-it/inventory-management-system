<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Label-{{ $product->sku }}</title>
    <style>
        /* Ukuran standar label termal (40mm x 20mm) */
        @page {
            size: 40mm 20mm;
            margin: 0;
        }
        body {
            margin: 0;
            padding: 0;
            font-family: 'Arial', sans-serif;
            -webkit-print-color-adjust: exact;
        }
        .label-box {
            width: 40mm;
            height: 20mm;
            display: flex;
            align-items: center;
            padding: 1mm;
            box-sizing: border-box;
            overflow: hidden;
        }
        .qr-code {
            width: 16mm;
            height: 16mm;
            flex-shrink: 0;
        }
        .qr-code svg {
            width: 100%;
            height: 100%;
        }
        .info {
            margin-left: 2mm;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            overflow: hidden;
        }
        .sku {
            font-size: 8pt;
            font-weight: bold;
            margin: 0;
            color: #000;
            font-family: 'Courier', monospace;
        }
        .product-name {
            font-size: 6.5pt;
            margin: 1px 0;
            line-height: 1.1;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .brand {
            font-size: 5.5pt;
            color: #666;
            text-transform: uppercase;
        }
    </style>
</head>
<body onload="window.print(); window.close();">
    <div class="label-box">
        <div class="qr-code">
            {!! $qrCode !!}
        </div>
        <div class="info">
            <p class="sku">{{ $product->sku }}</p>
            <p class="product-name">{{ $product->name }}</p>
            <p class="brand">{{ $product->brand->name ?? '-' }}</p>
        </div>
    </div>
</body>
</html>
