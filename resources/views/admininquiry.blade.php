<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Inquiry Management - Sport Indirect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>
@extends('layout.adminlayout')

@section('title', 'Inquiry Management - Sport Indirect')

@section('content')
<div class="container my-5">
    <h1 class="text-center mb-4">Inquiry Management</h1>

    <!-- Top Buttons: Search and Clear Search -->
    <div class="text-center mb-4">
        <button class="btn btn-secondary me-2" onclick="toggleSearchForm()">Search Inquiry</button>
        <button class="btn btn-info" onclick="clearSearch()">Clear Search</button>
    </div>

    <!-- Search Inquiry Form -->
    <div id="searchForm" class="border p-4 mb-4 bg-light rounded" style="display: none;">
        <h2>Search Inquiry</h2>
        <form id="searchInquiryForm" onsubmit="searchInquiry(event)">
            <div class="mb-3">
                <label for="searchQuery" class="form-label">Name, Email, or Subject</label>
                <input type="text" name="search_query" id="searchQuery" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary">Search</button>
            <button type="button" class="btn btn-danger" onclick="toggleSearchForm()">Cancel</button>
        </form>
    </div>

    <!-- Inquiry List Table -->
    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Subject</th>
                    <th>Message</th>
                    <th>Received On</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="inquiryTableBody">
                <!-- Populated dynamically via JavaScript -->
            </tbody>
        </table>
    </div>

    <!-- View Inquiry Modal -->
    <div id="viewInquiryModal" class="modal" style="display: none;">
        <div class="modal-dialog modal-lg">
            <div class="modal-content p-4">
                <h3>Inquiry Details</h3>
                <div id="inquiryDetails">
                    <p><strong>ID:</strong> <span id="inquiry-id"></span></p>
                    <p><strong>Name:</strong> <span id="inquiry-name"></span></p>
                    <p><strong>Email:</strong> <span id="inquiry-email"></span></p>
                    <p><strong>Subject:</strong> <span id="inquiry-subject"></span></p>
                    <p><strong>Message:</strong></p>
                    <div class="border p-3 bg-light" id="inquiry-message"></div>
                    <p><strong>Received On:</strong> <span id="inquiry-created"></span></p>
                </div>
                <button type="button" class="btn btn-secondary" onclick="closeViewModal()">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        loadInquiries();
    });

    function loadInquiries() {
        if ($('#inquiryTableBody').data('loading')) return;
        $('#inquiryTableBody').data('loading', true);

        $.ajax({
            url: '/api/inquiry',
            method: 'GET',
            success: function(data) {
                console.log('Inquiries loaded:', data);
                populateInquiryTable(data);
            },
            error: function(xhr) {
                console.error('Error loading inquiries:', xhr.status, xhr.statusText, xhr.responseJSON);
                alert('Failed to load inquiries. Status: ' + xhr.status + '. Error: ' + (xhr.responseJSON ? JSON.stringify(xhr.responseJSON) : xhr.statusText));
            },
            complete: function() {
                $('#inquiryTableBody').data('loading', false);
            }
        });
    }

    function populateInquiryTable(inquiries) {
        const tableBody = $('#inquiryTableBody');
        tableBody.empty();

        if (!inquiries || inquiries.length === 0) {
            tableBody.append('<tr><td colspan="7" class="text-center">No inquiries found.</td></tr>');
            return;
        }

        inquiries.forEach(inquiry => {
            const row = `
                <tr class="inquiry-row" 
                    data-inquiry-id="${inquiry.id}"
                    data-name="${inquiry.name}"
                    data-email="${inquiry.email}"
                    data-subject="${inquiry.subject}"
                    data-message="${inquiry.message}"
                    data-created="${inquiry.created_at}">
                    <td>${inquiry.id}</td>
                    <td>${inquiry.name}</td>
                    <td>${inquiry.email}</td>
                    <td>${inquiry.subject}</td>
                    <td>${inquiry.message.substring(0, 50)}${inquiry.message.length > 50 ? '...' : ''}</td>
                    <td>${new Date(inquiry.created_at).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })}</td>
                    <td>
                        <button class="btn btn-warning btn-sm" onclick="showViewInquiryModal(this)">View</button>
                        <button class="btn btn-danger btn-sm" onclick="deleteInquiry(${inquiry.id})">Delete</button>
                    </td>
                </tr>`;
            tableBody.append(row);
        });
    }

    function toggleSearchForm() {
        const searchForm = $('#searchForm');
        searchForm.toggle();
    }

    function searchInquiry(event) {
        event.preventDefault();
        const query = $('#searchQuery').val();

        $.ajax({
            url: '/api/inquiry',
            method: 'GET',
            data: { search_query: query },
            success: function(data) {
                console.log('Search Response:', data);
                populateInquiryTable(data);
                toggleSearchForm();
                $('#searchInquiryForm')[0].reset();
            },
            error: function(xhr) {
                console.error('Error searching inquiries:', xhr.status, xhr.statusText, xhr.responseJSON);
                alert('Failed to search inquiries. Status: ' + xhr.status + '. Error: ' + (xhr.responseJSON ? JSON.stringify(xhr.responseJSON) : xhr.statusText));
            }
        });
    }

    function clearSearch() {
        $('#searchForm').hide();
        $('#searchInquiryForm')[0].reset();
        loadInquiries();
    }

    function showViewInquiryModal(button) {
        const row = $(button).closest('tr');
        const id = row.data('inquiry-id');

        $.ajax({
            url: '/api/inquiry/' + id,
            method: 'GET',
            success: function(data) {
                console.log('Inquiry details:', data);
                $('#inquiry-id').text(data.id);
                $('#inquiry-name').text(data.name);
                $('#inquiry-email').text(data.email);
                $('#inquiry-subject').text(data.subject);
                $('#inquiry-message').text(data.message);
                $('#inquiry-created').text(data.created_at);
                $('#viewInquiryModal').show();
            },
            error: function(xhr) {
                console.error('Error loading inquiry:', xhr.status, xhr.statusText, xhr.responseJSON);
                alert('Failed to load inquiry details. Status: ' + xhr.status + '. Error: ' + (xhr.responseJSON ? JSON.stringify(xhr.responseJSON) : xhr.statusText));
            }
        });
    }

    function deleteInquiry(id) {
        if (confirm('Are you sure you want to delete this inquiry?')) {
            $.ajax({
                url: '/api/inquiry/' + id,
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    alert(response.message);
                    loadInquiries();
                },
                error: function(xhr) {
                    console.error('Error deleting inquiry:', xhr.status, xhr.statusText, xhr.responseJSON);
                    const error = xhr.responseJSON || {};
                    alert('Failed to delete inquiry. Status: ' + xhr.status + '. Error: ' + (error.message || 'Unknown error'));
                }
            });
        }
    }

    function closeViewModal() {
        $('#viewInquiryModal').hide();
    }
</script>
@endsection
</body>
</html>