<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Cart - Sport Indirect</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/cart.css') }}">
</head>

@extends('layout.userlayout')

@section('content')
<div class="container mt-5">
    <h2 class="fw-bold mb-4">Your Cart</h2>

    @php $subtotal = 0; @endphp

    @if(count($cartItems) > 0)
        @foreach($cartItems as $item)
            @php
                if (is_array($item)) {
                    $product = \App\Models\Product::with('productDetail')->find($item['product_id']);
                    if (!$product) continue;
                    $quantity = $item['quantity'] ?? 1;
                } else {
                    $product = $item->product;
                    $quantity = $item->quantity ?? 1;
                }

                $productId = is_array($item) ? $item['product_id'] : $item->product->id;
                $price = $product->productDetail->equipPrice ?? 0;
                $stock = $product->productDetail->stock ?? 0;
                $itemTotal = $price * $quantity;
                $itemName = $product->productName ?? 'Unknown Product';
            @endphp

            <div class="cart-item border-bottom py-3 d-flex justify-content-between align-items-center bg-white text-black"
                data-product-id="{{ $productId }}"
                data-base-price="{{ $price }}"
                data-max-stock="{{ $stock }}">
                <div>
                    <h5 class="mb-1">{{ $itemName }}</h5>
                </div>
                <div class="d-flex align-items-center">
                    <button class="btn btn-sm btn-outline-secondary minus-btn" data-product-id="{{ $productId }}">−</button>
                    <span class="mx-2 quantity-value">{{ $quantity }}</span>
                    <button class="btn btn-sm btn-outline-secondary plus-btn" data-product-id="{{ $productId }}">+</button>

                    <form action="{{ route('cart.delete') }}" method="POST" class="ms-3">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $productId }}">
                        <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                    </form>
                </div>
                <strong class="ms-3">RM {{ number_format($itemTotal, 2) }}</strong>
            </div>

        @php $subtotal += $itemTotal; @endphp
    @endforeach



        <!-- Summary -->
        <div class="mt-4 border-top pt-3">
            <h5>Summary</h5>
            <div id="itemSummaries"></div>
            <div class="d-flex justify-content-between mt-2">
                <strong>Service Fee:</strong>
                <span>RM 10.00</span>
            </div>
            <div class="d-flex justify-content-between fw-bold">
                <strong>Total:</strong>
                <span id="finalTotal">RM {{ number_format($subtotal + 10, 2) }}</span>
            </div>
        </div>

        <div class="mt-4 text-end">
            <a href="{{ route('cart.checkout') }}" class="btn btn-dark">Proceed to Checkout</a>
        </div>
    @else
        <p>Your cart is empty.</p>
    @endif
</div>
@endsection

@section('scripts')
<script>
   document.addEventListener("DOMContentLoaded", function () {
    function updateSummary() {
        let total = 0;
        const summaryContainer = document.getElementById("itemSummaries");
        summaryContainer.innerHTML = "";

        document.querySelectorAll(".cart-item").forEach(item => {
            let basePrice = parseFloat(item.getAttribute("data-base-price"));
            let quantity = parseInt(item.querySelector(".quantity-value").textContent);
            let subTotal = basePrice * quantity;
            total += subTotal;

            // Update the item total price on the page dynamically
            item.querySelector("strong").textContent = `RM ${subTotal.toFixed(2)}`;

            // Create the summary row for the item
            let row = document.createElement("div");
            row.classList.add("d-flex", "justify-content-between");
            let productName = item.querySelector("h5").textContent;
            row.innerHTML = `<span>${productName}:</span>
                             <span>RM ${basePrice.toFixed(2)} x ${quantity} = RM ${subTotal.toFixed(2)}</span>`;
            summaryContainer.appendChild(row);
        });

        document.getElementById("finalTotal").textContent = `RM ${(total + 10).toFixed(2)}`;
    }

    updateSummary();

    document.querySelectorAll(".cart-item").forEach((item) => {
        const minusBtn = item.querySelector(".minus-btn");
        const plusBtn = item.querySelector(".plus-btn");
        const quantitySpan = item.querySelector(".quantity-value");
        const productId = item.getAttribute('data-product-id');

        minusBtn.addEventListener("click", function () {
            const cartItem = this.closest(".cart-item");
            const quantitySpan = cartItem.querySelector(".quantity-value");
            const productId = cartItem.getAttribute("data-product-id");

            let quantity = parseInt(quantitySpan.textContent);
            if (quantity > 1) {
                quantity--;
                quantitySpan.textContent = quantity;

                fetch("{{ route('cart.update') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute("content")
                    },
                    body: JSON.stringify({
                        product_id: parseInt(productId),
                        quantity: quantity
                    })
                }).then(response => response.json())
                .then(data => {
                    console.log("Updated:", data);
                    updateSummary();
                }).catch(err => {
                    console.error("Error updating quantity:", err);
                });
            }
        });

        plusBtn.addEventListener("click", function () {
            const cartItem = this.closest(".cart-item");
            const quantitySpan = cartItem.querySelector(".quantity-value");
            const productId = cartItem.getAttribute("data-product-id");
            const maxStock = parseInt(cartItem.getAttribute("data-max-stock"));

            let quantity = parseInt(quantitySpan.textContent);
            if (quantity < maxStock) {
                quantity++;
                quantitySpan.textContent = quantity;

                fetch("{{ route('cart.update') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute("content")
                    },
                    body: JSON.stringify({
                        product_id: parseInt(productId),
                        quantity: quantity
                    })
                }).then(response => response.json())
                .then(data => {
                    console.log("Updated:", data);
                    updateSummary();
                }).catch(err => {
                    console.error("Error updating quantity:", err);
                });
            } else {
                alert("Sorry, you've reached the maximum stock available.");
            }
        });

    });
});


</script>
@endsection

