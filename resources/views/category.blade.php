<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Product - Sport Indirect</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/product.css') }}">
</head>

@extends('layout.userlayout')

@section('content')

<body>
    <!-- Top Controls -->
    <div class="container d-flex justify-content-between align-items-center my-3">
        <button class="btn btn-dark" onclick="toggleFilter()">Hide Filter</button>

        <div>
            <label for="sort" class="me-2">Sort By:</label>
            <select id="sort" class="form-select d-inline-block w-auto">
                <option value="newest">Newest</option>
                <option value="high-low">Price: High-Low</option>
                <option value="low-high">Price: Low-High</option>
            </select>
        </div>
    </div>

    <div class="container mt-4">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3" id="sidebar">
                <div class="bg-light p-3 rounded">
                    <h3 class="fw-bold text-black">{{ $category }}</h3>
                    <ul class="list-group" id="brand-list">
                        <li class="list-group-item"><a href="#" class="text-decoration-none text-dark" data-brand="All">All Brands</a></li>
                        <li class="list-group-item"><a href="#" class="text-decoration-none text-dark" data-brand="YONEX">YONEX</a></li>
                        <li class="list-group-item"><a href="#" class="text-decoration-none text-dark" data-brand="LI-NING">LI-NING</a></li>
                        <li class="list-group-item"><a href="#" class="text-decoration-none text-dark" data-brand="VICTOR">VICTOR</a></li>
                    </ul>
                </div>
            </div>

            <!-- Product Grid -->
            <div class="col-md-9">
                <div class="row" id="product-grid">
                    @foreach ($products as $product)
                        <div class="col-md-4 col-sm-6 mb-4 product-card" 
                             data-brand="{{ $product->productBrand }}"
                             data-price="{{ $product->productDetail->equipPrice }}"
                             data-created-at="{{ $product->created_at->toISOString() }}">
                            <a href="{{ route('product', $product->id) }}" class="text-decoration-none text-dark">
                                <div class="card shadow">
                                    <img src="{{ asset('images/' . $product->productDetail->imgPath) }}" class="card-img-top" alt="{{ $product->productName }}">
                                    <div class="card-body text-center">
                                        <h4 class="card-title">{{ $product->productName }}</h4>
                                        <p class="text-muted">{{ $product->productBrand }}</p>
                                        <p class="fw-bold">RM {{ number_format($product->productDetail->equipPrice, 2) }}</p>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript for Sidebar Toggle, Brand Filtering, and Sorting -->
    <script>
        // Toggle sidebar filter
        function toggleFilter() {
            let brandList = document.getElementById("brand-list");
            brandList.classList.toggle("d-none");
        }

        // Filter products based on selected brand
        document.querySelectorAll('#brand-list a').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                document.querySelectorAll('#brand-list a').forEach(el => el.classList.remove('fw-bold'));
                this.classList.add('fw-bold');

                const selectedBrand = this.getAttribute('data-brand');
                document.querySelectorAll('.product-card').forEach(card => {
                    const brand = card.getAttribute('data-brand');
                    card.style.display = (selectedBrand === "All" || brand === selectedBrand) ? "block" : "none";
                });
            });
        });

        // Sort products based on selected option
        document.getElementById('sort').addEventListener('change', function() {
            const sortValue = this.value;
            const productGrid = document.getElementById('product-grid');
            const productCards = Array.from(document.querySelectorAll('.product-card'));

            // Filter only visible cards (after brand filtering)
            const visibleCards = productCards.filter(card => card.style.display !== 'none');

            visibleCards.sort((a, b) => {
                if (sortValue === 'newest') {
                    const dateA = new Date(a.getAttribute('data-created-at'));
                    const dateB = new Date(b.getAttribute('data-created-at'));
                    return dateB - dateA; // Newest first
                } else if (sortValue === 'high-low') {
                    const priceA = parseFloat(a.getAttribute('data-price'));
                    const priceB = parseFloat(b.getAttribute('data-price'));
                    return priceB - priceA; // Highest price first
                } else if (sortValue === 'low-high') {
                    const priceA = parseFloat(a.getAttribute('data-price'));
                    const priceB = parseFloat(b.getAttribute('data-price'));
                    return priceA - priceB; // Lowest price first
                }
            });

            // Clear and re-append sorted cards
            productGrid.innerHTML = '';
            visibleCards.forEach(card => productGrid.appendChild(card));
        });
    </script>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
@endsection