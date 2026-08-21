<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Order History - Sport Indirect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/order.css') }}">
</head>

<body>
    @extends('layout.userlayout')

    @section('title', 'Order History - Sport Indirect')

    @section('content')
    <div class="container mt-5">
        <h2 class="fw-bold text-center mb-4">Order History</h2>

        <!-- Success Message -->
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Status Tabs -->
        <ul class="nav nav-tabs mb-4">
            <li class="nav-item">
                <a class="nav-link {{ $activeStatus == 'To Ship' ? 'active' : '' }}" href="?status=To Ship">To Ship</a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $activeStatus == 'Shipped' ? 'active' : '' }}" href="?status=Shipped">Shipped</a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $activeStatus == 'Received' ? 'active' : '' }}" href="?status=Received">Received</a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $activeStatus == 'Cancelled' ? 'active' : '' }}" href="?status=Cancelled">Cancelled</a>
            </li>
        </ul>

        <!-- Order List -->
        @if ($orders->isEmpty())
            <p class="text-center">No orders found.</p>
        @else
            <div class="row">
                @foreach ($orders as $order)
                    @if ($activeStatus == 'To Ship' && $order->status == 'To Ship' ||
                         $activeStatus == 'Shipped' && $order->status == 'Shipped' ||
                         $activeStatus == 'Received' && $order->status == 'Received' ||
                         $activeStatus == 'Cancelled' && $order->status == 'Cancelled')
                        <div class="col-md-6 mb-4">
                            <div class="card shadow-sm">
                                <div class="card-body">
                                    <h5 class="card-title">Order #{{ $order->id }}</h5>
                                    <p class="card-text">
                                        <strong>Total:</strong> RM {{ number_format($order->totalPrice, 2) }}<br>
                                        <strong>Delivery Method:</strong> {{ ucfirst($order->delivery_method) }}<br>
                                        <strong>Status:</strong> {{ $order->status }}<br>
                                        <strong>Placed On:</strong> {{ $order->created_at->format('d M Y') }}
                                    </p>
                                    <div class="d-flex gap-2">
                                        @if ($order->status == 'Shipped')
                                            <button class="btn btn-dark receive-order" data-order-id="{{ $order->id }}">Received</button>
                                        @elseif ($order->status == 'To Ship')
                                            <button class="btn btn-danger cancel-order" data-order-id="{{ $order->id }}">Cancel</button>
                                        @endif
                                        <a href="{{ route('order.show', $order->id) }}" class="btn btn-outline-dark">View Details</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        @endif
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Handle Receive button
        document.querySelectorAll('.receive-order').forEach(button => {
            button.addEventListener('click', function() {
                const orderId = this.getAttribute('data-order-id');
                if (confirm('Confirm that you have received this order?')) {
                    this.disabled = true;
                    this.textContent = 'Processing...';

                    fetch("{{ route('order.receive') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({ order_id: orderId })
                    })
                    .then(response => {
                        if (!response.ok) {
                            return response.text().then(text => {
                                throw new Error(`HTTP error! Status: ${response.status}, Response: ${text}`);
                            });
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.message === 'Order marked as received') {
                            alert('Order marked as Received!');
                            window.location.href = '?status=Received';
                        } else {
                            alert('Error: ' + (data.error || 'Unknown error'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Failed to mark order as received: ' + error.message);
                    })
                    .finally(() => {
                        this.disabled = false;
                        this.textContent = 'Received';
                    });
                }
            });
        });

        // Handle Cancel button
        document.querySelectorAll('.cancel-order').forEach(button => {
            button.addEventListener('click', function() {
                const orderId = this.getAttribute('data-order-id');
                if (confirm('Are you sure you want to cancel this order?')) {
                    this.disabled = true;
                    this.textContent = 'Processing...';

                    fetch("{{ route('order.cancel') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({ order_id: orderId })
                    })
                    .then(response => {
                        if (!response.ok) {
                            return response.text().then(text => {
                                throw new Error(`HTTP error! Status: ${response.status}, Response: ${text}`);
                            });
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.message === 'Order cancelled successfully') {
                            alert('Order cancelled successfully!');
                            window.location.href = '?status=Cancelled';
                        } else {
                            alert('Error: ' + (data.error || 'Unknown error'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Failed to cancel order: ' + error.message);
                    })
                    .finally(() => {
                        this.disabled = false;
                        this.textContent = 'Cancel';
                    });
                }
            });
        });
    </script>
    @endsection
</body>
</html>