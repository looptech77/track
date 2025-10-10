<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - {{ $sale->sale_number }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { font-size: 12px; }
        }
        .receipt {
            max-width: 400px;
            margin: 0 auto;
            font-family: 'Courier New', monospace;
        }
        .receipt-header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .receipt-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
        .receipt-total {
            border-top: 2px solid #000;
            padding-top: 10px;
            margin-top: 15px;
        }
        .dashed-line {
            border-top: 1px dashed #000;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="receipt">
            <!-- Header -->
            <div class="receipt-header">
                <h2 class="mb-1">trackPOS</h2>
                <p class="mb-1">Point of Sale System</p>
                <p class="mb-0">{{ now()->format('M j, Y g:i A') }}</p>
            </div>

            <!-- Sale Info -->
            <div class="mb-3">
                <div class="receipt-item">
                    <span>Sale #:</span>
                    <span>{{ $sale->sale_number }}</span>
                </div>
                <div class="receipt-item">
                    <span>Cashier:</span>
                    <span>{{ $sale->user->name }}</span>
                </div>
                @if($sale->customer)
                <div class="receipt-item">
                    <span>Customer:</span>
                    <span>{{ $sale->customer->name }}</span>
                </div>
                @endif
            </div>

            <div class="dashed-line"></div>

            <!-- Items -->
            <div class="mb-3">
                @foreach($sale->saleItems as $item)
                <div class="mb-2">
                    <div class="receipt-item">
                        <span>{{ $item->product->name }}</span>
                        <span>${{ number_format($item->total_price, 2) }}</span>
                    </div>
                    <div class="receipt-item small text-muted">
                        <span>{{ $item->quantity }} x ${{ number_format($item->unit_price, 2) }}</span>
                        <span></span>
                    </div>
                </div>
                @endforeach
            </div>

            <div class="dashed-line"></div>

            <!-- Totals -->
            <div class="receipt-total">
                <div class="receipt-item">
                    <span>Subtotal:</span>
                    <span>${{ number_format($sale->subtotal, 2) }}</span>
                </div>
                @if($sale->discount_amount > 0)
                <div class="receipt-item">
                    <span>Discount:</span>
                    <span>-${{ number_format($sale->discount_amount, 2) }}</span>
                </div>
                @endif
                @if($sale->tax_amount > 0)
                <div class="receipt-item">
                    <span>Tax:</span>
                    <span>${{ number_format($sale->tax_amount, 2) }}</span>
                </div>
                @endif
                <div class="receipt-item fw-bold">
                    <span>TOTAL:</span>
                    <span>${{ number_format($sale->total_amount, 2) }}</span>
                </div>
            </div>

            <div class="dashed-line"></div>

            <!-- Payment Info -->
            <div class="mb-3">
                <div class="receipt-item">
                    <span>Payment Method:</span>
                    <span>{{ ucfirst($sale->payment_method) }}</span>
                </div>
                <div class="receipt-item">
                    <span>Amount Paid:</span>
                    <span>${{ number_format($sale->paid_amount, 2) }}</span>
                </div>
                @if($sale->change_amount > 0)
                <div class="receipt-item">
                    <span>Change:</span>
                    <span>${{ number_format($sale->change_amount, 2) }}</span>
                </div>
                @endif
            </div>

            @if($sale->notes)
            <div class="dashed-line"></div>
            <div class="mb-3">
                <strong>Notes:</strong><br>
                {{ $sale->notes }}
            </div>
            @endif

            <div class="dashed-line"></div>

            <!-- Footer -->
            <div class="text-center mt-3">
                <p class="mb-1">Thank you for your business!</p>
                <p class="mb-0 small">{{ config('app.name') }}</p>
            </div>
        </div>

        <!-- Print Button -->
        <div class="text-center mt-4 no-print">
            <button class="btn btn-primary me-2" onclick="window.print()">
                <i class="bi bi-printer"></i> Print Receipt
            </button>
            <button class="btn btn-secondary" onclick="window.close()">
                Close
            </button>
        </div>
    </div>

    <script>
        // Auto print when page loads
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
</body>
</html>