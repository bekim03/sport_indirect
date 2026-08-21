<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Management - Sport Indirect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
@extends('layout.adminlayout')

@section('title', 'Product Management - Sport Indirect')

@section('content')
<div class="container my-5">
    <h1 class="text-center mb-4">Product Management</h1>

    <!-- Top Buttons: Create, Search, and Clear Search -->
    <div class="text-center mb-4">
        <button class="btn btn-primary me-2" onclick="toggleCreateForm()">Create New Product</button>
        <button class="btn btn-secondary me-2" onclick="toggleSearchForm()">Search Product</button>
        <button class="btn btn-info" onclick="clearSearch()">Clear Search</button>
    </div>

    <!-- Create Product Form -->
    <div id="createForm" class="border p-4 mb-4 bg-light rounded" style="display: none;">
        <h2>Create New Product</h2>
        <form id="createProductForm" onsubmit="createProduct(event)" enctype="multipart/form-data">
            @csrf
            <div class="mb-3">
                <label for="productName" class="form-label">Product Name</label>
                <input type="text" name="productName" id="productName" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="productCategory" class="form-label">Category</label>
                <select name="productCategory" id="productCategory" class="form-control" required>
                    <option value="">Select Category</option>
                    <option value="Racquet">Racquet</option>
                    <option value="Shuttlecock">Shuttlecock</option>
                    <option value="Bags">Bags</option>
                    <option value="Footwear">Footwear</option>
                    <option value="Apparel">Apparel</option>
                </select>
            </div>
            <div class="mb-3">
                <label for="productBrand" class="form-label">Brand</label>
                <input type="text" name="productBrand" id="productBrand" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea name="description" id="description" class="form-control" required></textarea>
            </div>
            <div class="mb-3">
                <label for="stock" class="form-label">Stock</label>
                <input type="number" name="stock" id="stock" class="form-control" min="0" required>
            </div>
            <div class="mb-3">
                <label for="equipPrice" class="form-label">Price (RM)</label>
                <input type="number" step="0.01" name="equipPrice" id="equipPrice" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="productImage" class="form-label">Product Image</label>
                <input type="file" name="productImage" id="productImage" class="form-control" accept="image/*" required>
            </div>
            <button type="submit" class="btn btn-success">Create Product</button>
            <button type="button" class="btn btn-danger" onclick="toggleCreateForm()">Cancel</button>
        </form>
    </div>

    <!-- Search Product Form -->
    <div id="searchForm" class="border p-4 mb-4 bg-light rounded" style="display: none;">
        <h2>Search Product</h2>
        <form id="searchProductForm" onsubmit="searchProduct(event)">
            <div class="mb-3">
                <label for="searchQuery" class="form-label">Product Name or ID</label>
                <input type="text" name="search_query" id="searchQuery" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary">Search</button>
            <button type="button" class="btn btn-danger" onclick="toggleSearchForm()">Cancel</button>
        </form>
    </div>

    <!-- Product List Table -->
    <table class="table table-striped table-hover">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Category</th>
                <th>Brand</th>
                <th>Description</th>
                <th>Stock</th>
                <th>Price (RM)</th>
                <th>Image</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="productTableBody">
            <!-- Populated dynamically via JavaScript -->
        </tbody>
    </table>
</div>

<!-- Edit Product Modal -->
<div id="editProductModal" class="modal" style="display: none;">
    <div class="modal-dialog">
        <div class="modal-content p-4">
            <h3>Edit Product</h3>
            <form id="editProductForm" onsubmit="saveProductEdit(event)" enctype="multipart/form-data">
                <input type="hidden" id="editProductId">
                <div class="mb-3">
                    <label for="editProductName" class="form-label">Product Name</label>
                    <input type="text" name="productName" id="editProductName" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="editProductCategory" class="form-label">Category</label>
                    <select name="productCategory" id="editProductCategory" class="form-control" required>
                        <option value="">Select Category</option>
                        <option value="Racquet">Racquet</option>
                        <option value="Shuttlecock">Shuttlecock</option>
                        <option value="Bags">Bags</option>
                        <option value="Footwear">Footwear</option>
                        <option value="Apparel">Apparel</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="editProductBrand" class="form-label">Brand</label>
                    <input type="text" name="productBrand" id="editProductBrand" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="editProductDescription" class="form-label">Description</label>
                    <textarea name="description" id="editProductDescription" class="form-control" required></textarea>
                </div>
                <div class="mb-3">
                    <label for="editProductStock" class="form-label">Stock</label>
                    <input type="number" name="stock" id="editProductStock" class="form-control" min="0" required>
                </div>
                <div class="mb-3">
                    <label for="editProductPrice" class="form-label">Price (RM)</label>
                    <input type="number" step="0.01" name="equipPrice" id="editProductPrice" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="editProductImage" class="form-label">Product Image</label>
                    <input type="file" name="productImage" id="editProductImage" class="form-control" accept="image/*">
                </div>
                <button type="submit" class="btn btn-success">Save</button>
                <button type="button" class="btn btn-danger" onclick="closeEditModal()">Cancel</button>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        loadProducts();
    });

    function loadProducts() {
        if ($('#productTableBody').data('loading')) return;
        $('#productTableBody').data('loading', true);

        $.ajax({
            url: '/api/product',
            method: 'GET',
            success: function(data) {
                console.log('API Response:', data);
                populateProductTable(data);
            },
            error: function(xhr) {
                console.error('Error loading products:', xhr.responseJSON);
                alert('Failed to load products: ' + (xhr.responseJSON?.message || 'Unknown error'));
            },
            complete: function() {
                $('#productTableBody').data('loading', false);
            }
        });
    }

    function populateProductTable(products) {
        const tableBody = $('#productTableBody');
        tableBody.empty();

        if (!products || products.length === 0) {
            tableBody.append('<tr><td colspan="9" class="text-center">No products found.</td></tr>');
            return;
        }

        products.forEach(product => {
            const detail = product.product_detail || {};
            const row = `
                <tr class="product-row" 
                    data-product-id="${product.id}"
                    data-name="${product.productName || ''}"
                    data-category="${product.productCategory || ''}"
                    data-brand="${product.productBrand || ''}"
                    data-description="${detail.description || ''}"
                    data-stock="${detail.stock || 0}"
                    data-price="${detail.equipPrice || 0}"
                    data-image="${detail.imgPath || ''}">
                    <td>${product.id}</td>
                    <td>${product.productName || 'N/A'}</td>
                    <td>${product.productCategory || 'N/A'}</td>
                    <td>${product.productBrand || 'N/A'}</td>
                    <td>${detail.description || 'No description'}</td>
                    <td>${detail.stock || 0}</td>
                    <td>${parseFloat(detail.equipPrice || 0).toFixed(2)}</td>
                    <td><img src="${detail.imgPath ? '/images/' + detail.imgPath : '/images/placeholder.png'}" alt="${product.productName || 'Product'}" class="img-thumbnail" style="width: 60px;" onerror="this.src='/images/placeholder.png'"></td>
                    <td>
                        <a href="#" class="btn btn-warning btn-sm" onclick="showEditProductModal(this)">Edit</a>
                        <button class="btn btn-danger btn-sm" onclick="deleteProduct(${product.id})">Delete</button>
                    </td>
                </tr>`;
            tableBody.append(row);
        });
    }

    function toggleCreateForm() {
        $('#searchForm').hide();
        $('#createForm').toggle();
    }

    function toggleSearchForm() {
        $('#createForm').hide();
        $('#searchForm').toggle();
    }

    function createProduct(event) {
        event.preventDefault();
        const form = $('#createProductForm');
        const formData = new FormData(form[0]);
        formData.append('_token', $('input[name="_token"]').val());

        console.log('Submitting create product form:', Array.from(formData.entries()));

        $.ajax({
            url: '/api/product',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                console.log('Create Response:', response);
                alert(response.message);
                toggleCreateForm();
                form[0].reset();
                loadProducts();
            },
            error: function(xhr) {
                console.error('Error creating product:', xhr.responseJSON);
                let errorMessage = xhr.responseJSON.message || 'Failed to create product';
                if (xhr.responseJSON.errors) {
                    errorMessage += '\nValidation errors:\n' + 
                        Object.entries(xhr.responseJSON.errors)
                            .map(([field, messages]) => `${field}: ${messages.join(', ')}`)
                            .join('\n');
                } else if (xhr.responseJSON.error) {
                    errorMessage += '\nDetails: ' + xhr.responseJSON.error;
                }
                alert(errorMessage);
            }
        });
    }

    function showEditProductModal(button) {
        const row = $(button).closest('tr');
        $('#editProductId').val(row.data('product-id'));
        $('#editProductName').val(row.data('name'));
        $('#editProductCategory').val(row.data('category'));
        $('#editProductBrand').val(row.data('brand'));
        $('#editProductDescription').val(row.data('description'));
        $('#editProductStock').val(row.data('stock'));
        $('#editProductPrice').val(row.data('price'));
        $('#editProductModal').show();
    }

    function saveProductEdit(event) {
        event.preventDefault();
        const id = $('#editProductId').val();
        const formData = new FormData($('#editProductForm')[0]);
        formData.append('_method', 'PUT');
        formData.append('_token', $('input[name="_token"]').val());

        console.log('Submitting edit product form:', Array.from(formData.entries()));

        $.ajax({
            url: `/api/product/${id}`,
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                console.log('Update Response:', response);
                alert(response.message);
                closeEditModal();
                loadProducts();
            },
            error: function(xhr) {
                console.error('Error updating product:', xhr.responseJSON);
                let errorMessage = xhr.responseJSON.message || 'Failed to update product';
                if (xhr.responseJSON.errors) {
                    errorMessage += '\nValidation errors:\n' + 
                        Object.entries(xhr.responseJSON.errors)
                            .map(([field, messages]) => `${field}: ${messages.join(', ')}`)
                            .join('\n');
                } else if (xhr.responseJSON.error) {
                    errorMessage += '\nDetails: ' + xhr.responseJSON.error;
                }
                alert(errorMessage);
            }
        });
    }

    function deleteProduct(id) {
        if (confirm('Are you sure you want to delete this product?')) {
            $.ajax({
                url: `/api/product/${id}`,
                method: 'DELETE',
                data: { _token: $('input[name="_token"]').val() },
                success: function(response) {
                    console.log('Delete Response:', response);
                    alert(response.message);
                    loadProducts();
                },
                error: function(xhr) {
                    console.error('Error deleting product:', xhr.responseJSON);
                    alert(xhr.responseJSON.message + ': ' + (xhr.responseJSON.error || 'Delete failed'));
                }
            });
        }
    }

    function searchProduct(event) {
        event.preventDefault();
        const query = $('#searchQuery').val();

        $.get(`/api/product/search?search_query=${encodeURIComponent(query)}`, function(data) {
            console.log('Search Response:', data);
            populateProductTable(data);
            toggleSearchForm();
            $('#searchProductForm')[0].reset();
        }).fail(function(xhr) {
            console.error('Error searching products:', xhr.responseJSON);
            alert('Failed to search products: ' + (xhr.responseJSON?.message || 'Unknown error'));
        });
    }

    function clearSearch() {
        loadProducts();
        $('#searchForm').hide();
        $('#searchProductForm')[0].reset();
    }

    function closeEditModal() {
        $('#editProductModal').hide();
    }
</script>
@endsection
</body>
</html>