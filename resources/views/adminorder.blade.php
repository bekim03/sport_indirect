<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Order Management - Sport Indirect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>
@extends('layout.adminlayout')

@section('title', 'Order Management - Sport Indirect')

@section('content')
<div class="container my-5">
    <h1 class="text-center mb-4">Order Management</h1>

    <!-- Top Buttons and Filters -->
    <div class="text-center mb-4">
        <button class="btn btn-secondary me-2" onclick="toggleSearchOrder()">Search Order</button>
        <select id="statusFilter" class="btn btn-secondary me-2" onchange="loadOrders()">
            <option value="All">All Statuses</option>
            <option value="To Ship">To Ship</option>
            <option value="Shipped">Shipped</option>
            <option value="Received">Received</option>
            <option value="Cancelled">Cancelled</option>
        </select>
        <select id="deliveryFilter" class="btn btn-secondary me-2" onchange="loadOrders()">
            <option value="All">All Delivery Methods</option>
            <option value="delivery">Delivery</option>
            <option value="pickup">Pickup</option>
        </select>
        <button id="clearSearchBtn" class="btn btn-outline-danger ms-2" onclick="clearSearch()">Clear Search</button>
    </div>

    <!-- Search Order Form -->
    <div id="searchOrderForm" class="border p-4 mb-4 bg-light rounded" style="display: none;">
        <h2>Search Order</h2>
        <form id="searchOrderForm" onsubmit="searchOrder(event)">
            <div class="mb-3">
                <label for="searchQuery" class="form-label">Order ID or Customer Name</label>
                <input type="text" name="search_query" id="searchQuery" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
    </div>

    <!-- Order List Table -->
    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead class="table-dark">
                <tr>
                    <th>Order ID</th>
                    <th>Username</th>
                    <th>Address</th>
                    <th>Payment Method</th>
                    <th>Recipient Name</th>
                    <th>Recipient Phone</th>
                    <th>Products</th>
                    <th>Delivery Method</th>
                    <th>Status</th>
                    <th>Total (RM)</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="orderTableBody">
                <!-- Populated dynamically via JavaScript -->
            </tbody>
        </table>
    </div>

    <!-- Ship Order Modal -->
    <div id="shipOrderModal" class="modal" style="display: none;">
        <div class="modal-dialog">
            <div class="modal-content p-4">
                <h3>Ship Order</h3>
                <form id="shipOrderForm">
                    <input type="hidden" id="shipOrderId">
                    <button type="submit" class="btn btn-success">Ship Order</button>
                    <button type="button" class="btn btn-danger" onclick="closeShipModal()">Cancel</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Loading Spinner -->
    <div id="loadingSpinner" style="display: none;" class="text-center">
        <div class="spinner-border" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        loadOrders();
    });

    function loadOrders() {
        $('#loadingSpinner').show();
        const status = $('#statusFilter').val();
        const deliveryMethod = $('#deliveryFilter').val();
        $.ajax({
            url: '/api/orders',
            method: 'GET',
            data: { status, delivery_method: deliveryMethod },
            success: function(response) {
                if (response && Array.isArray(response.orders)) {
                    populateOrderTable(response.orders);
                } else {
                    console.error('Invalid orders response:', response);
                    alert('Failed to load orders: Invalid response format');
                    populateOrderTable([]);
                }
                $('#loadingSpinner').hide();
            },
            error: function(xhr) {
                console.error('Error loading orders:', xhr.status, xhr.statusText, xhr.responseJSON);
                alert('Failed to load orders: ' + (xhr.responseJSON?.message || 'Unknown error'));
                populateOrderTable([]);
                $('#loadingSpinner').hide();
            }
        });
    }

    function populateOrderTable(orders) {
        const tableBody = $('#orderTableBody');
        tableBody.empty();

        if (!orders || orders.length === 0) {
            tableBody.append('<tr><td colspan="11" class="text-center">No orders found.</td></tr>');
            return;
        }

        orders.forEach(order => {
            const products = order.order_details?.length ? 
                order.order_details.map(detail => 
                    `${detail.product?.productName || 'Unknown'} (Qty: ${detail.quantity}, RM ${Number(detail.subPrice).toFixed(2)})`
                ).join('<br>') : 'No products';

            const address = order.address ? 
                `${order.address.addressLine}, ${order.address.city}, ${order.address.state} ${order.address.postcode}` : 
                (order.delivery_method === 'pickup' ? order.pickup_branch : 'N/A');

            const row = `
                <tr class="order-row" data-order-id="${order.id}" data-status="${order.status}">
                    <td>${order.id}</td>
                    <td>${order.user?.username || 'Guest'}</td>
                    <td>${address}</td>
                    <td>${order.payment_method}</td>
                    <td>${order.recipient_name}</td>
                    <td>${order.recipient_phone}</td>
                    <td>${products}</td>
                    <td>${order.delivery_method}</td>
                    <td>${order.status}</td>
                    <td>${Number(order.totalPrice).toFixed(2)}</td>
                    <td>
                        ${order.status === 'To Ship' ? `<button class="btn btn-success btn-sm" onclick="showShipOrderModal(${order.id})">Ship</button>` : ''}
                        ${order.status === 'To Ship' ? `<button class="btn btn-danger btn-sm" onclick="cancelOrder(${order.id})">Cancel</button>` : ''}
                    </td>
                </tr>`;
            tableBody.append(row);
        });
    }

    function toggleSearchOrder() {
        $('#searchOrderForm').toggle();
    }

    function searchOrder(event) {
        event.preventDefault();
        const query = $('#searchQuery').val();
        if (!query.trim()) {
            alert('Search query is required');
            return;
        }

        $.ajax({
            url: '/api/orders/search',
            method: 'GET',
            data: { search_query: query },
            success: function(response) {
                if (response && Array.isArray(response.orders)) {
                    populateOrderTable(response.orders);
                } else {
                    console.error('Invalid search response:', response);
                    alert('Failed to search orders: Invalid response format');
                    populateOrderTable([]);
                }
                toggleSearchOrder();
                $('#searchOrderForm')[0].reset();
                $('#clearSearchBtn').show();
            },
            error: function(xhr) {
                console.error('Error searching orders:', xhr.status, xhr.statusText, xhr.responseJSON);
                alert('Failed to search orders: ' + (xhr.responseJSON?.message || 'Unknown error'));
                $('#clearSearchBtn').hide();
            }
        });
    }

    function clearSearch() {
        $('#searchQuery').val('');
        $('#statusFilter').val('All');
        $('#deliveryFilter').val('All');
        loadOrders();
    }

    function showShipOrderModal(orderId) {
        $('#shipOrderId').val(orderId);
        $('#shipOrderModal').show();
    }

    function closeShipModal() {
        $('#shipOrderModal').hide();
    }

    $('#shipOrderForm').on('submit', function(event) {
        event.preventDefault();
        const orderId = $('#shipOrderId').val();

        $.ajax({
            url: `/api/orders/${orderId}/ship`,
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') // CSRF protection
            },
            success: function(response) {
                alert('Order marked as shipped!');
                closeShipModal();
                loadOrders(); // Refresh the order list
            },
            error: function(xhr) {
                console.error('Failed to ship order:', xhr.status, xhr.statusText, xhr.responseJSON);
                alert('Failed to ship order: ' + (xhr.responseJSON?.message || 'Unknown error'));
            }
        });
    });

    function cancelOrder(orderId) {
        if (confirm('Are you sure you want to cancel this order?')) {
            $.ajax({
                url: `/api/orders/${orderId}/cancel`,
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    alert(response.message);
                    loadOrders();
                },
                error: function(xhr) {
                    console.error('Error cancelling order:', xhr.status, xhr.statusText, xhr.responseJSON);
                    alert('Failed to cancel order: ' + (xhr.responseJSON?.message || 'Unknown error'));
                }
            });
        }
    }
</script>
@endsection
</body>
</html>