<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Price Approval Required</title>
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
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .section {
            margin-bottom: 20px;
            padding: 15px;
            border-left: 4px solid #007bff;
            background-color: #f8f9fa;
        }
        .item-details {
            background-color: #e9ecef;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .price-highlight {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #dee2e6;
            font-size: 14px;
            color: #6c757d;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🚨 Price Approval Required</h1>
        <p>A price change in a checkin requires your approval.</p>
    </div>

    <div class="section">
        <h2>📋 Checkin Details</h2>
        <p><strong>Reference:</strong> {{ $priceApproval->checkin->reference }}</p>
        <p><strong>Date:</strong> {{ $priceApproval->checkin->date }}</p>
        <p><strong>Contact:</strong> {{ $priceApproval->checkin->contact->name ?? 'N/A' }}</p>
        <p><strong>Warehouse:</strong> {{ $priceApproval->checkin->warehouse->name ?? 'N/A' }}</p>
        <p><strong>Created by:</strong> {{ $priceApproval->checkin->user->name ?? 'N/A' }}</p>
    </div>

    <div class="section">
        <h2>📦 Item Details</h2>
        <p><strong>Name:</strong> {{ $priceApproval->item->name ?? 'N/A' }}</p>
        <p><strong>Code:</strong> {{ $priceApproval->item->code ?? 'N/A' }}</p>
    </div>

    <div class="price-highlight">
        <h3>💰 Price Change Summary</h3>
        <p><strong>Original Price:</strong> {{ number_format($priceApproval->old_price, 2) }}</p>
        <p><strong>New Price:</strong> {{ number_format($priceApproval->new_price, 2) }}</p>
        <p><strong>Price Difference:</strong> <span style="color: #dc3545; font-weight: bold;">{{ number_format($priceApproval->price_difference, 2) }}</span></p>
    </div>

    <div class="section">
        <h2>✅ Action Required</h2>
        <p>Please review this price change and approve or reject it in the approval system.</p>
        <p>This approval request is currently pending your decision.</p>
    </div>

    <div class="footer">
        <p><strong>System:</strong> {{ config('app.name') }}</p>
        <p><strong>Generated:</strong> {{ now()->format('Y-m-d H:i:s') }}</p>
        <p>This is an automated notification. Please do not reply to this email.</p>
    </div>
</body>
</html>
