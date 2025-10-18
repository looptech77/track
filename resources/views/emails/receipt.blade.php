<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #{{ $sale->id }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #007bff;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .company-name {
            font-size: 28px;
            font-weight: bold;
            color: #007bff;
            margin-bottom: 5px;
        }
        .receipt-title {
            font-size: 24px;
            color: #333;
            margin-bottom: 10px;
        }
        .receipt-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        .info-section {
            flex: 1;
            min-width: 250px;
            margin-bottom: 20px;
        }
        .info-section h3 {
            color: #007bff;
            margin-bottom: 10px;
            font-size: 16px;
        }
        .info-section p {
            margin: 5px 0;
            font-size: 14px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .items-table th,
        .items-table td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        .items-table th {
            background-color: #007bff;
            color: white;
            font-weight: bold;
        }
        .items-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .total-section {
            text-align: right;
            margin-bottom: 30px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 5px 0;
        }
        .total-row.grand-total {
            font-weight: bold;
            font-size: 18px;
            border-top: 2px solid #007bff;
            padding-top: 15px;
            color: #007bff;
        }
        .footer {
            text-align: center;
            border-top: 1px solid #ddd;
            padding-top: 20px;
            color: #666;
            font-size: 14px;
        }
        .thank-you {
            font-size: 18px;
            color: #007bff;
            font-weight: bold;
            margin-bottom: 15px;
        }
        @media (max-width: 600px) {
            .receipt-info {
                flex-direction: column;
            }
            .items-table {
                font-size: 12px;
            }
            .items-table th,
            .items-table td {
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="company-name">{{ config('app.name', 'TrackPOS') }}</div>
        <div class="receipt-title">Digital Receipt</div>
        <p>Receipt #{{ $sale->id }}</p>
    </div>

    <div class="receipt-info">
        <div class="info-section">
            <h3>Sale Information</h3>
            <p><strong>Date:</strong> {{ $sale->created_at->format('M d, Y') }}</p>
            <p><strong>Time:</strong> {{ $sale->created_at->format('h:i A') }}</p>
            <p><strong>Cashier:</strong> {{ $sale->user->name ?? 'N/A' }}</p>
            <p><strong>Payment Method:</strong> {{ ucfirst($sale->payment_method) }}</p>
        </div>

        @if($sale->customer)
        <div class="info-section">
            <h3>Customer Information</h3>
            <p><strong>Name:</strong> {{ $sale->customer->name }}</p>
            @if($sale->customer->email)
                <p><strong>Email:</strong> {{ $sale->customer->email }}</p>
            @endif
            @if($sale->customer->phone)
                <p><strong>Phone:</strong> {{ $sale->customer->phone }}</p>
            @endif
        </div>
        @endif
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th>Item</th>
                <th>Qty</th>
                <th>Price</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->saleItems as $item)
            <tr>
                <td>
                    <strong>{{ $item->product->name }}</strong>
                    @if($item->product->sku)
                        <br><small>SKU: {{ $item->product->sku }}</small>
                    @endif
                </td>
                <td>{{ $item->quantity }}</td>
                <td>${{ number_format($item->price, 2) }}</td>
                <td>${{ number_format($item->quantity * $item->price, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="total-section">
        <div class="total-row">
            <span>Subtotal:</span>
            <span>${{ number_format($sale->subtotal, 2) }}</span>
        </div>
        
        @if($sale->discount_amount > 0)
        <div class="total-row">
            <span>Discount:</span>
            <span>-${{ number_format($sale->discount_amount, 2) }}</span>
        </div>
        @endif
        
        @if($sale->tax_amount > 0)
        <div class="total-row">
            <span>Tax:</span>
            <span>${{ number_format($sale->tax_amount, 2) }}</span>
        </div>
        @endif
        
        <div class="total-row grand-total">
            <span>Total:</span>
            <span>${{ number_format($sale->total, 2) }}</span>
        </div>
        
        <div class="total-row">
            <span>Amount Paid:</span>
            <span>${{ number_format($sale->amount_paid, 2) }}</span>
        </div>
        
        @if($sale->change_amount > 0)
        <div class="total-row">
            <span>Change:</span>
            <span>${{ number_format($sale->change_amount, 2) }}</span>
        </div>
        @endif
    </div>

    <div class="footer">
        <div class="thank-you">Thank you for your business!</div>
        <p>This is a digital receipt for your records.</p>
        <p>For questions or concerns, please contact us.</p>
        @if(config('mail.from.address'))
            <p>Email: {{ config('mail.from.address') }}</p>
        @endif
    </div>
</body>
</html>