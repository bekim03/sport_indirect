<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Checkout - Sport Indirect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/checkout.css') }}">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

@extends('layout.userlayout')

@section('title', 'Checkout - Sport Indirect')

@section('content')

<div class="container mt-5 p-4 shadow rounded bg-white">
    <h2 class="fw-bold text-center mb-4">Check Out</h2>

    <!-- Order Summary -->
    <div id="order-summary" class="border p-3 bg-light rounded shadow-sm mb-4">
        <h4 class="fw-bold text-center mb-3">Order Summary</h4>
        <div class="receipt-items">
            @forelse($cartItems as $item)
                @php
                    $product = is_object($item) && isset($item->product) ? $item->product : (is_array($item) && isset($item['product']) ? $item['product'] : null);
                    $detail = $product && isset($product->productDetail) ? $product->productDetail : ['equipPrice' => 0];
                    $price = $detail['equipPrice'] ?? 0;
                    $quantity = is_object($item) ? ($item->quantity ?? 1) : (is_array($item) ? ($item['quantity'] ?? 1) : 1);
                    $productName = $product ? ($product->productName ?? 'Unknown Product') : 'Unknown Product';
                @endphp
                <div class="d-flex justify-content-between border-bottom py-2">
                    <div>
                        <strong>{{ $productName }}</strong>
                    </div>
                    <div>
                        <span class="text-muted">{{ $quantity }} x RM {{ number_format($price, 2) }}</span> =
                        <strong>RM {{ number_format($price * $quantity, 2) }}</strong>
                    </div>
                </div>
            @empty
                <p class="text-center">Your cart is empty.</p>
            @endforelse
        </div>

        <div class="mt-3">
            <div class="d-flex justify-content-between">
                <span>Subtotal:</span>
                <span id="receiptSubtotal">RM 0.00</span>
            </div>
            <div class="d-flex justify-content-between">
                <span>Service Fee:</span>
                <span id="receiptDelivery">RM 10.00</span>
            </div>
            <div class="d-flex justify-content-between">
                <span>Estimated Delivery:</span>
                <span id="receiptDeliveryTime">3-5 days</span>
            </div>
            <hr>
            <div class="d-flex justify-content-between fw-bold">
                <strong>Total:</strong>
                <strong id="receiptTotal">RM 0.00</strong>
            </div>
        </div>
    </div>

    <!-- Delivery Method -->
    <h4 class="fw-bold">Delivery Method</h4>
    <div class="btn-group w-100 mb-4">
        <button class="btn btn-dark w-50" onclick="selectMethod('delivery')">Delivery</button>
        <button class="btn btn-outline-dark w-50" onclick="selectMethod('pickup')">Pick Up</button>
    </div>

    <!-- Delivery Form -->
    <div id="delivery-form">
        <h5 class="fw-bold bg-white text-black">Delivery Information</h5>
        @if (auth()->check())
            <select class="form-select mb-3" id="saved-address" onchange="loadSavedAddress()">
                <option value="">Enter new address</option>
                @foreach (auth()->user()->addresses as $address)
                    <option value="{{ $address->id }}" 
                            data-name="{{ $address->name }}"
                            data-phone="{{ $address->phoneNo }}"
                            data-address="{{ $address->addressLine }}"
                            data-city="{{ $address->city }}"
                            data-state="{{ $address->state }}"
                            data-postcode="{{ $address->postcode }}">
                        {{ $address->name }} - {{ $address->addressLine }}
                    </option>
                @endforeach
            </select>
        @endif
        <input type="text" class="form-control mb-3" id="fullName" placeholder="Full Name" value="{{ old('fullName') }}">
        <input type="text" class="form-control mb-3" id="address" placeholder="Address" value="{{ old('address') }}">
        <input type="text" class="form-control mb-3" id="phoneNumber" placeholder="Phone Number" value="{{ old('phoneNumber') }}">
        <input type="text" class="form-control mb-3" id="city" placeholder="City" value="{{ old('city') }}">
        <input type="text" class="form-control mb-3" id="state" placeholder="State" value="{{ old('state') }}">
        <input type="text" class="form-control mb-3" id="postcode" placeholder="Postcode" value="{{ old('postcode') }}">
    </div>

    <!-- Pickup Form -->
    <div id="pickup-form" class="d-none">
        <h5 class="fw-bold bg-white text-black">Pick Up Information</h5>
        <select class="form-select mb-3" id="pickup-branch">
            <option value="">Select Nearest Branch</option>
            <!-- Populated dynamically via JavaScript -->
        </select>
        <h6 class="fw-bold bg-white text-black">Person Picking Up</h6>
        <input type="text" class="form-control mb-3" id="pickup-fullname" placeholder="Full Name" value="{{ old('pickup-fullname') }}">
        <input type="text" class="form-control mb-3" id="pickup-phone" placeholder="Phone Number" value="{{ old('pickup-phone') }}">
    </div>

    <!-- Payment Section -->
    <h4 class="fw-bold bg-white text-black">Payment</h4>
    <select class="form-select mb-3" id="payment-method">
        <option value="Credit/Debit Card">Credit/Debit Card</option>
        <option value="PayPal">PayPal</option>
        <option value="Online Banking">Online Banking</option>
        <option value="GrabPay">GrabPay</option>
    </select>
    
    <button class="btn btn-dark w-100" id="paymentButton" onclick="processPayment()">Pay Now</button>
</div>

@php
$formattedCartItems = [];
foreach ($cartItems as $item) {
    $product = is_object($item) && isset($item->product) ? $item->product : (is_array($item) && isset($item['product']) ? $item['product'] : null);
    $quantity = is_object($item) ? ($item->quantity ?? 1) : (is_array($item) ? ($item['quantity'] ?? 1) : 1);
    $equipPrice = $product && isset($product->productDetail) ? ($product->productDetail->equipPrice ?? 0) : 0;
    
    $formattedCartItems[] = [
        'product_id' => $product ? $product->id : 0,
        'quantity' => $quantity,
        'subPrice' => $equipPrice * $quantity,
        'product' => [
            'id' => $product ? $product->id : 0,
            'productName' => $product ? ($product->productName ?? 'Unknown Product') : 'Unknown Product',
            'productDetail' => [
                'equipPrice' => $equipPrice,
            ],
        ],
    ];
}
@endphp

<!-- JavaScript -->
<script>
    const user_id = {{ auth()->id() ?? 'null' }};
    const cartItems = @json($formattedCartItems);
    const total = cartItems.reduce((sum, item) => sum + (item.subPrice || 0), 0) + 10;

    // Fetch store locations and populate pickup branch dropdown
    $(document).ready(function() {
        $.ajax({
            url: '/api/location',
            method: 'GET',
            success: function(response) {
                const branchSelect = $('#pickup-branch');
                branchSelect.empty();
                branchSelect.append('<option value="">Select Nearest Branch</option>');

                if (response && Array.isArray(response) && response.length > 0) {
                    response.forEach(store => {
                        branchSelect.append(
                            `<option value="${store.id}">${store.storeName}</option>`
                        );
                    });
                } else {
                    branchSelect.append(
                        '<option value="" disabled>No branches available</option>'
                    );
                }
            },
            error: function(xhr) {
                console.error('Error fetching store locations:', xhr.status, xhr.statusText, xhr.responseJSON);
                const branchSelect = $('#pickup-branch');
                branchSelect.empty();
                branchSelect.append(
                    '<option value="" disabled>Error loading branches</option>'
                );
                alert('Failed to load store locations: ' + (xhr.responseJSON?.message || 'Unknown error'));
            }
        });
    });

    function selectMethod(method) {
        const deliveryBtn = document.querySelector('.btn-group .btn:first-child');
        const pickupBtn = document.querySelector('.btn-group .btn:last-child');
        if (method === 'delivery') {
            document.getElementById('delivery-form').classList.remove('d-none');
            document.getElementById('pickup-form').classList.add('d-none');
            deliveryBtn.classList.add('btn-dark');
            deliveryBtn.classList.remove('btn-outline-dark');
            pickupBtn.classList.add('btn-outline-dark');
            pickupBtn.classList.remove('btn-dark');
        } else {
            document.getElementById('pickup-form').classList.remove('d-none');
            document.getElementById('delivery-form').classList.add('d-none');
            pickupBtn.classList.add('btn-dark');
            pickupBtn.classList.remove('btn-outline-dark');
            deliveryBtn.classList.add('btn-outline-dark');
            deliveryBtn.classList.remove('btn-dark');
        }
    }

    function loadSavedAddress() {
        const select = document.getElementById('saved-address');
        if (!select) return;
        const option = select.options[select.selectedIndex];
        
        document.getElementById('fullName').value = option.getAttribute('data-name') || '';
        document.getElementById('phoneNumber').value = option.getAttribute('data-phone') || '';
        document.getElementById('address').value = option.getAttribute('data-address') || '';
        document.getElementById('city').value = option.getAttribute('data-city') || '';
        document.getElementById('state').value = option.getAttribute('data-state') || '';
        document.getElementById('postcode').value = option.getAttribute('data-postcode') || '';
    }

    function processPayment() {
        const paymentButton = document.getElementById("paymentButton");
        paymentButton.disabled = true;
        paymentButton.textContent = "Processing...";

        const selectedMethod = document.querySelector('.btn-group .btn-dark')?.textContent.trim().toLowerCase() === 'delivery' ? 'delivery' : 'pickup';
        const paymentMethod = document.querySelector("#payment-method").value;

        // Validate CSRF token
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        if (!csrfToken) {
            alert("CSRF token is missing. Please refresh the page.");
            paymentButton.disabled = false;
            paymentButton.textContent = "Pay Now";
            return;
        }

        // Validate cart
        if (!cartItems.length) {
            alert("Your cart is empty.");
            paymentButton.disabled = false;
            paymentButton.textContent = "Pay Now";
            return;
        }

        // Validate required fields
        let errors = [];
        let fullName, phoneNumber, selectedBranch, pickupFullName, pickupPhoneNumber, selectedAddressId;

        if (selectedMethod === 'delivery') {
            selectedAddressId = user_id ? document.querySelector("#saved-address")?.value : null;
            fullName = document.querySelector("#delivery-form #fullName")?.value.trim();
            phoneNumber = document.querySelector("#delivery-form #phoneNumber")?.value.trim();
            const address = document.querySelector("#delivery-form #address")?.value.trim();
            const city = document.querySelector("#delivery-form #city")?.value.trim();
            const state = document.querySelector("#delivery-form #state")?.value.trim();
            const postcode = document.querySelector("#delivery-form #postcode")?.value.trim();

            if (!selectedAddressId) {
                // Validate new address fields if no saved address is selected
                if (!fullName) errors.push("Delivery: Full Name is required.");
                if (fullName && fullName.length > 50) errors.push("Delivery: Full Name must be 50 characters or less.");
                if (!phoneNumber) errors.push("Delivery: Phone Number is required.");
                if (phoneNumber && phoneNumber.length > 20) errors.push("Delivery: Phone Number must be 20 characters or less.");
                if (!address) errors.push("Delivery: Address is required.");
                if (address && address.length > 255) errors.push("Delivery: Address must be 255 characters or less.");
                if (!city) errors.push("Delivery: City is required.");
                if (city && city.length > 50) errors.push("Delivery: City must be 50 characters or less.");
                if (!state) errors.push("Delivery: State is required.");
                if (state && state.length > 50) errors.push("Delivery: State must be 50 characters or less.");
                if (!postcode) errors.push("Delivery: Postcode is required.");
                if (postcode && postcode.length > 10) errors.push("Delivery: Postcode must be 10 characters or less.");
            }
        } else {
            selectedBranch = document.querySelector("#pickup-form #pickup-branch")?.value;
            pickupFullName = document.querySelector("#pickup-form #pickup-fullname")?.value.trim();
            pickupPhoneNumber = document.querySelector("#pickup-form #pickup-phone")?.value.trim();

            if (!selectedBranch || selectedBranch === "") errors.push("Pickup: Please select a valid branch.");
            if (!pickupFullName) errors.push("Pickup: Full Name is required.");
            if (pickupFullName && pickupFullName.length > 50) errors.push("Pickup: Full Name must be 50 characters or less.");
            if (!pickupPhoneNumber) errors.push("Pickup: Phone Number is required.");
            if (pickupPhoneNumber && pickupPhoneNumber.length > 20) errors.push("Pickup: Phone Number must be 20 characters or less.");
        }

        if (errors.length > 0) {
            alert("Please fix the following errors:\n- " + errors.join("\n- "));
            paymentButton.disabled = false;
            paymentButton.textContent = "Pay Now";
            return;
        }

        const orderData = {
            user_id: user_id,
            address_id: selectedMethod === 'delivery' ? selectedAddressId || null : null,
            totalPrice: total,
            service_fee: 10,
            estimated_delivery: "3-5 days",
            delivery_method: selectedMethod,
            payment_method: paymentMethod,
            recipient_name: selectedMethod === 'delivery' ? fullName : pickupFullName,
            recipient_phone: selectedMethod === 'delivery' ? phoneNumber : pickupPhoneNumber,
            pickup_branch_id: selectedMethod === 'pickup' ? selectedBranch : null,
            products: cartItems.map(item => ({
                product_id: item.product_id,
                quantity: item.quantity,
                subPrice: item.subPrice,
            })),
            deliveryDetails: selectedMethod === 'delivery' && !selectedAddressId ? {
                fullName,
                phoneNumber,
                addressLine: document.querySelector("#delivery-form #address").value.trim(),
                city: document.querySelector("#delivery-form #city").value.trim(),
                state: document.querySelector("#delivery-form #state").value.trim(),
                postcode: document.querySelector("#delivery-form #postcode").value.trim(),
            } : null,
        };

        console.log('Order Data:', JSON.stringify(orderData, null, 2));
        console.log('Order Store URL:', "{{ route('order.store') }}");

        fetch("{{ route('order.store') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify(orderData)
        })
        .then(response => {
            console.log('Response Status:', response.status);
            console.log('Response Headers:', response.headers.get('content-type'));
            if (response.status === 419) {
                throw new Error('CSRF token mismatch. Please refresh the page and try again.');
            }
            if (!response.ok) {
                return response.text().then(text => {
                    console.error('Response Text:', text);
                    throw new Error(`HTTP error! Status: ${response.status}, Response: ${text}`);
                });
            }
            return response.json();
        })
        .then(data => {
            console.log('Response Data:', data);
            if (data.message === 'Order created successfully') {
                alert(data.success_message || "Order placed successfully!");
                window.location.href = user_id ? "{{ route('order') }}" : "{{ route('order.show', ':id') }}".replace(':id', data.order.id);
            } else {
                let errorMsg = data.errors ? Object.values(data.errors).flat().join('\n') : (data.error || 'Unknown error');
                alert('Error creating order:\n' + errorMsg);
            }
        })
        .catch(error => {
            console.error('Fetch Error:', error);
            alert('Payment failed: ' + error.message);
        })
        .finally(() => {
            paymentButton.disabled = false;
            paymentButton.textContent = "Pay Now";
        });
    }

    document.addEventListener("DOMContentLoaded", function () {
        let subtotal = cartItems.reduce((sum, item) => sum + (item.subPrice || 0), 0);
        document.getElementById("receiptSubtotal").textContent = "RM " + subtotal.toFixed(2);
        document.getElementById("receiptTotal").textContent = "RM " + (subtotal + 10.00).toFixed(2);
    });
</script>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
@endsection