<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Product Details - Sport Indirect</title>
  <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('css/productdetail.css') }}">
</head>

@extends('layout.userlayout')

@section('content')
<div class="container mt-4">
    <!-- Flash Messages -->
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    
    <div class="row">
        <!-- Image Section -->
        <div class="col-md-6">
            <div class="mb-3">
                <img id="mainImage" src="{{ asset('images/' . $product->productDetail->imgPath) }}" alt="{{ $product->productName }}" class="img-fluid rounded">
            </div>
        </div>

        <!-- Product Details Section -->
        <div class="col-md-6">
            <h2 class="fw-bold">{{ $product->productName }}</h2>
                <p class="fs-4 fw-bold">RM {{ number_format($product->productDetail->equipPrice, 2) }}</p>
                <p class="mt-4">{{ $product->productDetail->description }}</p>

                <form action="{{ route('cart.add') }}" method="POST">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="size" id="selectedSizeInput">

                    <button type="submit" class="btn w-100 mt-4 add-to-cart" 
                        style="background-color: white; color: black; border: 2px solid black;">
                        Add to Bag
                    </button>
                </form>
        </div>
    </div>
</div>
@endsection
