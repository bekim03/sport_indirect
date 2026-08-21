<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - Sport Indirect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/order.css') }}">
</head>

@extends('layout.userlayout')

@section('title', 'Order Details - Sport Indirect')

@section('content')

<div class="container mt-5">
    <h2 class="fw-bold text-center mb-4">Order Details #{{ $order->id }}</h2>

    <div class="card shadow-sm">
        <div class="card-body">
            <h5 class="card-title">Order Summary</h5>
            <p class="card-text">
                <strong>Total:</strong> RM {{ number_format($order->totalPrice, 2) }}<br>
                <strong>Service Fee:</strong> RM {{ number_format($order->service_fee ?? 0, 2) }}<br>
                <strong>Delivery Method:</strong> {{ ucfirst($order->delivery_method) }}<br>
                <strong>Status:</strong> {{ $order->status }}<br>
                <strong>Placed On:</strong> {{ $order->created_at->format('d M Y') }}<br>
                <strong>Payment Method:</strong> {{ $order->payment_method }}<br>
                <strong>Recipient Name:</strong> {{ $order->recipient_name }}<br>
                <strong>Recipient Phone:</strong> {{ $order->recipient_phone }}<br>
                @if ($order->delivery_method === 'delivery')
                    <strong>Delivery Address:</strong><br>
                    @if ($order->address)
                        <strong>Name:</strong> {{ $order->address->name }}<br>
                        <strong>Phone Number:</strong> {{ $order->address->phoneNo }}<br>
                        <strong>Address Line:</strong> {{ $order->address->addressLine }}<br>
                        <strong>City:</strong> {{ $order->address->city }}<br>
                        <strong>State:</strong> {{ $order->address->state }}<br>
                        <strong>Postcode:</strong> {{ $order->address->postcode }}
                    @else
                        <em>Address not available</em>
                    @endif
                @elseif ($order->delivery_method === 'pickup')
                    <strong>Pickup Branch:</strong> {{ $order->pickup_branch }}<br>
                @endif
            </p>

            <h5 class="mt-4">Items</h5>
            <ul class="list-group mb-4">
                @foreach ($order->orderDetails as $detail)
                    <li class="list-group-item">
                        <strong>{{ $detail->product->productName }}</strong><br>
                        Quantity: {{ $detail->quantity }}<br>
                        Price: RM {{ number_format($detail->subPrice, 2) }}
                    </li>
                @endforeach
            </ul>

            <a href="{{ route('order') }}?status=Completed" class="btn btn-outline-dark">Back to Orders</a>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

@endsection
</html>