<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Sport Indirect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
@extends('layout.adminlayout')

@section('title', 'User Management - Sport Indirect')

@section('content')
<div class="container my-5">
    <h1 class="text-center mb-4">User Management</h1>

    <!-- Top Buttons: Create, Search, and Clear Search -->
    <div class="text-center mb-4">
        <button class="btn btn-primary me-2" onclick="toggleCreateForm()">Create New User</button>
        <button class="btn btn-secondary me-2" onclick="toggleSearchForm()">Search User</button>
        <button class="btn btn-info" onclick="clearSearch()">Clear Search</button>
    </div>

    <!-- Create User Form -->
    <div id="createForm" class="border p-4 mb-4 bg-light rounded" style="display: none;">
        <h2>Create New User</h2>
        <div id="createError" class="alert alert-danger" style="display: none;"></div>
        <form id="createUserForm" onsubmit="createUser(event)">
            @csrf
            <div class="mb-3">
                <label for="userRole" class="form-label">Role</label>
                <select name="userRole" id="userRole" class="form-control" required>
                    <option value="User">User</option>
                    <option value="Admin">Admin</option>
                </select>
            </div>
            <div class="mb-3">
                <label for="userEmail" class="form-label">Email</label>
                <input type="email" name="email" id="userEmail" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="userName" class="form-label">Username</label>
                <input type="text" name="username" id="userName" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="userPassword" class="form-label">Password</label>
                <div class="input-group">
                    <input type="password" name="password" id="userPassword" class="form-control" required>
                    <button type="button" class="btn btn-outline-secondary" onclick="togglePasswordVisibility('userPassword')">Show</button>
                </div>
            </div>
            <div class="mb-3">
                <label for="userPasswordConfirmation" class="form-label">Confirm Password</label>
                <div class="input-group">
                    <input type="password" name="password_confirmation" id="userPasswordConfirmation" class="form-control" required>
                    <button type="button" class="btn btn-outline-secondary" onclick="togglePasswordVisibility('userPasswordConfirmation')">Show</button>
                </div>
            </div>
            <div class="mb-3">
                <label for="userDob" class="form-label">Date of Birth</label>
                <input type="date" name="dob" id="userDob" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label">Security Question</label>
                <select name="security_question" id="securityQuestion" class="form-control" required>
                    <option value="">Select a question</option>
                    <!-- Populated dynamically -->
                </select>
                <label class="form-label mt-2">Answer</label>
                <input type="text" name="security_answer" id="securityAnswer" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-success">Create User</button>
            <button type="button" class="btn btn-danger" onclick="toggleCreateForm()">Cancel</button>
        </form>
    </div>

    <!-- Search User Form -->
    <div id="searchForm" class="border p-4 mb-4 bg-light rounded" style="display: none;">
        <h2>Search User</h2>
        <form id="searchUserForm" onsubmit="searchUser(event)">
            <div class="mb-3">
                <label for="searchQuery" class="form-label">User ID or Username</label>
                <input type="text" name="search_query" id="searchQuery" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary">Search</button>
            <button type="button" class="btn btn-danger" onclick="toggleSearchForm()">Cancel</button>
        </form>
    </div>

    <!-- User List Table -->
    <table class="table table-striped table-hover">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>User Role</th>
                <th>Email</th>
                <th>Username</th>
                <th>Password</th>
                <th>Date of Birth</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="userTableBody">
            <!-- Populated dynamically via JavaScript -->
        </tbody>
    </table>
</div>

<!-- Edit User Modal -->
<div id="editUserModal" class="modal" style="display: none;">
    <div class="modal-dialog">
        <div class="modal-content p-4">
            <h3>Edit User</h3>
            <form id="editUserForm" onsubmit="saveUserEdit(event)">
                <input type="hidden" id="editUserId">
                <div class="mb-3">
                    <label for="editUserRole" class="form-label">Role</label>
                    <select id="editUserRole" class="form-control" required>
                        <option value="User">User</option>
                        <option value="Admin">Admin</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="editUserEmail" class="form-label">Email</label>
                    <input type="email" id="editUserEmail" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="editUserName" class="form-label">Username</label>
                    <input type="text" id="editUserName" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="editUserPassword" class="form-label">Password (leave blank to keep unchanged)</label>
                    <div class="input-group">
                        <input type="password" id="editUserPassword" class="form-control">
                        <button type="button" class="btn btn-outline-secondary" onclick="togglePasswordVisibility('editUserPassword')">Show</button>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="editUserPasswordConfirmation" class="form-label">Confirm Password</label>
                    <div class="input-group">
                        <input type="password" id="editUserPasswordConfirmation" class="form-control">
                        <button type="button" class="btn btn-outline-secondary" onclick="togglePasswordVisibility('editUserPasswordConfirmation')">Show</button>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="editUserDob" class="form-label">Date of Birth</label>
                    <input type="date" id="editUserDob" class="form-control">
                </div>
                <button type="submit" class="btn btn-success">Save</button>
                <button type="button" class="btn btn-danger" onclick="closeEditModal()">Cancel</button>
            </form>
        </div>
    </div>
</div>

<script>
    let securityQuestions = [];

    $(document).ready(function() {
        loadUsers();
        loadSecurityQuestions();
    });

    function loadSecurityQuestions() {
        $.ajax({
            url: '/api/security-questions',
            method: 'GET',
            success: function(data) {
                securityQuestions = Array.isArray(data) ? data : [];
                populateSecurityQuestionFields();
            },
            error: function(xhr) {
                console.error('Error loading security questions:', xhr.responseJSON);
                alert('Failed to load security questions: ' + (xhr.responseJSON?.message || 'Unknown error'));
            }
        });
    }

    function populateSecurityQuestionFields() {
        const options = `<option value="">Select a question</option>` + 
                        securityQuestions.map(q => `<option value="${q.question}">${q.question}</option>`).join('');
        $('#securityQuestion').html(options);
    }

    function togglePasswordVisibility(inputId) {
        const input = document.getElementById(inputId);
        const button = input.nextElementSibling;
        input.type = input.type === 'password' ? 'text' : 'password';
        button.textContent = input.type === 'password' ? 'Show' : 'Hide';
    }

    function loadUsers() {
        if ($('#userTableBody').data('loading')) return;
        $('#userTableBody').data('loading', true);

        $.ajax({
            url: '/api/user',
            method: 'GET',
            success: function(data) {
                console.log('Load Users Response:', data);
                populateUserTable(data);
            },
            error: function(xhr) {
                console.error('Error loading users:', xhr.responseJSON);
                let errorMessage = 'Failed to load users: ' + (xhr.responseJSON?.message || 'Unknown error');
                if (xhr.status === 403) {
                    errorMessage = 'Access denied: You do not have admin privileges.';
                }
                alert(errorMessage);
            },
            complete: function() {
                $('#userTableBody').data('loading', false);
            }
        });
    }

    function populateUserTable(users) {
        const tableBody = $('#userTableBody');
        tableBody.empty();

        if (!users || users.length === 0) {
            tableBody.append('<tr><td colspan="8" class="text-center">No users found.</td></tr>');
            return;
        }

        users.forEach(user => {
            const securityAnswers = user.security_answers ? JSON.stringify(user.security_answers) : '{}';
            const row = `
                <tr class="user-row" 
                    data-user-id="${user.id}"
                    data-role="${user.userRole}"
                    data-email="${user.email}"
                    data-username="${user.username}"
                    data-password="${user.password}"
                    data-dob="${user.dob || ''}"
                    data-security-answers='${securityAnswers}'>
                    <td>${user.id}</td>
                    <td>${user.userRole}</td>
                    <td>${user.email}</td>
                    <td>${user.username}</td>
                    <td>${user.password ? user.password.substring(0, 10) + '' : 'N/A'}</td>
                    <td>${user.dob || 'N/A'}</td>
                    <td>
                        <a href="#" class="btn btn-warning btn-sm" onclick="showEditUserModal(this)">Edit</a>
                        <button class="btn btn-danger btn-sm" onclick="deleteUser(${user.id})">Delete</button>
                    </td>
                </tr>`;
            tableBody.append(row);
        });
    }

    function toggleCreateForm() {
        $('#createForm').toggle();
        $('#searchForm').hide();
        $('#createError').hide().empty();
    }

    function toggleSearchForm() {
        $('#searchForm').toggle();
        $('#createForm').hide();
    }

    function createUser(event) {
        event.preventDefault();
        const question = $('#securityQuestion').val();
        const answer = $('#securityAnswer').val().trim();

        if (!question || !answer) {
            $('#createError').html('Please select a security question and provide an answer.').show();
            return;
        }

        const formData = {
            userRole: $('#userRole').val(),
            email: $('#userEmail').val(),
            username: $('#userName').val(),
            password: $('#userPassword').val(),
            password_confirmation: $('#userPasswordConfirmation').val(),
            dob: $('#userDob').val() || null,
            security_question: question,
            security_answers: JSON.stringify({ question: question, answer: answer }),
            _token: $('input[name="_token"]').val()
        };

        console.log('Submitting create user form:', formData);

        $('#createError').hide().empty();

        $.ajax({
            url: '/api/user',
            method: 'POST',
            data: formData,
            success: function(response) {
                console.log('Create User Response:', response);
                alert(response.message);
                toggleCreateForm();
                $('#createUserForm')[0].reset();
                loadUsers();
            },
            error: function(xhr) {
                console.error('Error creating user:', xhr.responseJSON);
                let errorMessage = xhr.responseJSON?.message || 'Failed to create user';
                if (xhr.responseJSON?.errors) {
                    errorMessage = '<ul>' + 
                        Object.entries(xhr.responseJSON.errors)
                            .map(([field, messages]) => `<li>${field}: ${messages.join(', ')}</li>`)
                            .join('') + '</ul>';
                } else if (xhr.responseJSON?.error) {
                    errorMessage += '<br>Details: ' + xhr.responseJSON.error;
                } else {
                    errorMessage += '<br>Response: ' + xhr.responseText.substring(0, 100);
                }
                $('#createError').html(errorMessage).show();
            }
        });
    }

    function showEditUserModal(button) {
        const row = $(button).closest('tr');
        const securityAnswers = JSON.parse(row.data('security-answers') || '{}');

        $('#editUserId').val(row.data('user-id'));
        $('#editUserRole').val(row.data('role'));
        $('#editUserEmail').val(row.data('email'));
        $('#editUserName').val(row.data('username'));
        $('#editUserPassword').val('');
        $('#editUserPasswordConfirmation').val('');
        $('#editUserDob').val(row.data('dob'));

        $('#editUserModal').show();
    }

    function saveUserEdit(event) {
        event.preventDefault();
        const id = $('#editUserId').val();
        const formData = {
            userRole: $('#editUserRole').val(),
            email: $('#editUserEmail').val(),
            username: $('#editUserName').val(),
            password: $('#editUserPassword').val() || undefined,
            password_confirmation: $('#editUserPasswordConfirmation').val() || undefined,
            dob: $('#editUserDob').val() || null,
            _token: $('input[name="_token"]').val(),
            _method: 'PUT'
        };

        console.log('Submitting edit user form:', formData);

        $.ajax({
            url: `/api/user/${id}`,
            method: 'POST',
            data: formData,
            success: function(response) {
                console.log('Update User Response:', response);
                alert(response.message);
                closeEditModal();
                loadUsers();
            },
            error: function(xhr) {
                console.error('Error updating user:', xhr.responseJSON);
                let errorMessage = xhr.responseJSON.message || 'Failed to update user';
                if (xhr.responseJSON.errors) {
                    errorMessage = '<ul>' + 
                        Object.entries(xhr.responseJSON.errors)
                            .map(([field, messages]) => `<li>${field}: ${messages.join(', ')}</li>`)
                            .join('') + '</ul>';
                } else if (xhr.responseJSON.error) {
                    errorMessage += '<br>Details: ' + xhr.responseJSON.error;
                }
                alert(errorMessage);
            }
        });
    }

    function deleteUser(id) {
        if (confirm('Are you sure you want to delete this user?')) {
            $.ajax({
                url: `/api/user/${id}`,
                method: 'DELETE',
                data: { _token: $('input[name="_token"]').val() },
                success: function(response) {
                    console.log('Delete User Response:', response);
                    alert(response.message);
                    loadUsers();
                },
                error: function(xhr) {
                    console.error('Error deleting user:', xhr.responseJSON);
                    alert(xhr.responseJSON.message + ': ' + (xhr.responseJSON.error || 'Delete failed'));
                }
            });
        }
    }

    function searchUser(event) {
        event.preventDefault();
        const query = $('#searchQuery').val();

        $.get(`/api/user/search?search_query=${encodeURIComponent(query)}`, function(data) {
            console.log('Search User Response:', data);
            populateUserTable(data);
            toggleSearchForm();
            $('#searchUserForm')[0].reset();
        }).fail(function(xhr) {
            console.error('Error searching users:', xhr.responseJSON);
            alert('Failed to search users: ' + (xhr.responseJSON?.message || 'Unknown error'));
        });
    }

    function clearSearch() {
        loadUsers();
        $('#searchForm').hide();
        $('#searchUserForm')[0].reset();
    }

    function closeEditModal() {
        $('#editUserModal').hide();
    }
</script>
@endsection
</body>
</html>