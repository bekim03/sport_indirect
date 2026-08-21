<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Location Management - Sport Indirect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>
@extends('layout.adminlayout')

@section('title', 'Location Management - Sport Indirect')

@section('content')
<div class="container my-5">
    <h1 class="text-center mb-4">Location Management</h1>

    <!-- Top Buttons: Create -->
    <div class="text-center mb-4">
        <button class="btn btn-primary" onclick="toggleCreateForm()">Create New Location</button>
    </div>

    <!-- Create Location Form -->
    <div id="createForm" class="border p-4 mb-4 bg-light rounded" style="display: none;">
        <h2>Create New Location</h2>
        <form id="createLocationForm">
            @csrf
            <div class="mb-3">
                <label for="storeName" class="form-label">Store Name</label>
                <input type="text" name="storeName" id="storeName" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="address" class="form-label">Address</label>
                <input type="text" name="address" id="address" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="operationHour" class="form-label">Operation Hours</label>
                <input type="text" name="operationHour" id="operationHour" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="phoneNo" class="form-label">Phone Number</label>
                <input type="text" name="phoneNo" id="phoneNo" class="form-control">
            </div>
            <div class="mb-3">
                <label for="latitude" class="form-label">Latitude</label>
                <input type="number" name="latitude" id="latitude" class="form-control" step="any" placeholder="e.g., 3.1390">
            </div>
            <div class="mb-3">
                <label for="longitude" class="form-label">Longitude</label>
                <input type="number" name="longitude" id="longitude" class="form-control" step="any" placeholder="e.g., 101.6869">
            </div>
            <button type="submit" class="btn btn-success">Create Location</button>
            <button type="button" class="btn btn-danger" onclick="toggleCreateForm()">Cancel</button>
        </form>
    </div>

    <!-- Location List Table -->
    <table class="table table-striped table-hover">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Store Name</th>
                <th>Address</th>
                <th>Operation Hours</th>
                <th>Phone Number</th>
                <th>Latitude</th>
                <th>Longitude</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="locationTableBody">
            <!-- Populated dynamically via JavaScript -->
        </tbody>
    </table>
</div>

<!-- Edit Location Modal -->
<div id="editLocationModal" class="modal" style="display: none;">
    <div class="modal-dialog">
        <div class="modal-content p-4">
            <h3>Edit Location</h3>
            <form id="editLocationForm">
                <input type="hidden" id="editLocationId">
                <div class="mb-3">
                    <label for="editStoreName" class="form-label">Store Name</label>
                    <input type="text" id="editStoreName" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="editAddress" class="form-label">Address</label>
                    <input type="text" id="editAddress" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="editOperationHour" class="form-label">Operation Hours</label>
                    <input type="text" id="editOperationHour" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="editPhoneNo" class="form-label">Phone Number</label>
                    <input type="text" id="editPhoneNo" class="form-control">
                </div>
                <div class="mb-3">
                    <label for="editLatitude" class="form-label">Latitude</label>
                    <input type="number" id="editLatitude" class="form-control" step="any" placeholder="e.g., 3.1390">
                </div>
                <div class="mb-3">
                    <label for="editLongitude" class="form-label">Longitude</label>
                    <input type="number" id="editLongitude" class="form-control" step="any" placeholder="e.g., 101.6869">
                </div>
                <button type="submit" class="btn btn-success">Save</button>
                <button type="button" class="btn btn-danger" onclick="closeEditModal()">Cancel</button>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        loadLocations();
    });

    function loadLocations() {
        if ($('#locationTableBody').data('loading')) return;
        $('#locationTableBody').data('loading', true);

        $.ajax({
            url: '/api/location',
            method: 'GET',
            success: function(data) {
                console.log('Locations loaded:', data);
                populateLocationTable(data);
            },
            error: function(xhr) {
                console.error('Error loading locations:', xhr.status, xhr.statusText, xhr.responseJSON);
                alert('Failed to load locations. Status: ' + xhr.status + '. Error: ' + (xhr.responseJSON ? JSON.stringify(xhr.responseJSON) : xhr.statusText));
            },
            complete: function() {
                $('#locationTableBody').data('loading', false);
            }
        });
    }

    function populateLocationTable(locations) {
        const tableBody = $('#locationTableBody');
        tableBody.empty();

        if (!locations || locations.length === 0) {
            tableBody.append('<tr><td colspan="8" class="text-center">No locations found.</td></tr>');
            return;
        }

        locations.forEach(location => {
            const row = `
                <tr class="location-row"
                    data-location-id="${location.id}"
                    data-store-name="${location.storeName}"
                    data-address="${location.address}"
                    data-operation-hour="${location.operationHour}"
                    data-phone-no="${location.phoneNo || ''}"
                    data-latitude="${location.latitude || ''}"
                    data-longitude="${location.longitude || ''}">
                    <td>${location.id}</td>
                    <td>${location.storeName}</td>
                    <td>${location.address}</td>
                    <td>${location.operationHour}</td>
                    <td>${location.phoneNo || 'N/A'}</td>
                    <td>${location.latitude || 'N/A'}</td>
                    <td>${location.longitude || 'N/A'}</td>
                    <td>
                        <a href="#" class="btn btn-warning btn-sm" onclick="showEditLocationModal(this)">Edit</a>
                        <button class="btn btn-danger btn-sm" onclick="deleteLocation(${location.id})">Delete</button>
                    </td>
                </tr>`;
            tableBody.append(row);
        });
    }

    function toggleCreateForm() {
        const createForm = $('#createForm');
        createForm.toggle();
    }

    function createLocation(event) {
        event.preventDefault();
        const form = $('#createLocationForm')[0];
        const formData = new FormData(form);

        $.ajax({
            url: '/api/location',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                alert(response.message);
                toggleCreateForm();
                form.reset();
                loadLocations();
            },
            error: function(xhr) {
                console.error('Error creating location:', xhr.status, xhr.statusText, xhr.responseJSON);
                const error = xhr.responseJSON || {};
                let errorMessage = error.message || 'Unknown error';
                if (error.errors) {
                    errorMessage += ': ' + Object.values(error.errors).flat().join(', ');
                }
                alert('Failed to create location. Status: ' + xhr.status + '. Error: ' + errorMessage);
            }
        });
    }

    function showEditLocationModal(button) {
        const row = $(button).closest('tr');
        $('#editLocationId').val(row.data('location-id'));
        $('#editStoreName').val(row.data('store-name'));
        $('#editAddress').val(row.data('address'));
        $('#editOperationHour').val(row.data('operation-hour'));
        $('#editPhoneNo').val(row.data('phone-no'));
        $('#editLatitude').val(row.data('latitude'));
        $('#editLongitude').val(row.data('longitude'));
        $('#editLocationModal').show();
    }

    function saveLocationEdit(event) {
        event.preventDefault();
        const id = $('#editLocationId').val();
        const data = {
            storeName: $('#editStoreName').val(),
            address: $('#editAddress').val(),
            operationHour: $('#editOperationHour').val(),
            phoneNo: $('#editPhoneNo').val(),
            latitude: $('#editLatitude').val(),
            longitude: $('#editLongitude').val(),
            _method: 'PUT'
        };

        $.ajax({
            url: '/api/location/' + id,
            method: 'POST',
            data: data,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                alert(response.message);
                closeEditModal();
                loadLocations();
            },
            error: function(xhr) {
                console.error('Error updating location:', xhr.status, xhr.statusText, xhr.responseJSON);
                const error = xhr.responseJSON || {};
                let errorMessage = error.message || 'Unknown error';
                if (error.errors) {
                    errorMessage += ': ' + Object.values(error.errors).flat().join(', ');
                }
                alert('Failed to update location. Status: ' + xhr.status + '. Error: ' + errorMessage);
            }
        });
    }

    function deleteLocation(id) {
        if (confirm('Are you sure you want to delete this location?')) {
            $.ajax({
                url: '/api/location/' + id,
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    alert(response.message);
                    loadLocations();
                },
                error: function(xhr) {
                    console.error('Error deleting location:', xhr.status, xhr.statusText, xhr.responseJSON);
                    const error = xhr.responseJSON || {};
                    alert('Failed to delete location. Status: ' + xhr.status + '. Error: ' + (error.message || 'Unknown error'));
                }
            });
        }
    }

    function closeEditModal() {
        $('#editLocationModal').hide();
    }

    // Attach form submit handlers
    $('#createLocationForm').on('submit', createLocation);
    $('#editLocationForm').on('submit', saveLocationEdit);
</script>
@endsection
</body>
</html>