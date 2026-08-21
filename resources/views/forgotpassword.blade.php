<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">

    <script>
        function checkPasswordsMatch() {
            let password = document.getElementById("password").value;
            let confirmPassword = document.getElementById("confirm_password").value;
            let errorElement = document.getElementById("confirmPasswordError");
            if (password !== confirmPassword || password === "") {
                errorElement.style.display = "block";
            } else {
                errorElement.style.display = "none";
            }
        }

        function validatePassword() {
            let password = document.getElementById("password").value;
            let errorElement = document.getElementById("passwordError");
            let regex = /^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[@$!%*?&#])[A-Za-z\d@$!%*?&#]{6,}$/;
            if (!regex.test(password)) {
                errorElement.style.display = "block";
            } else {
                errorElement.style.display = "none";
            }
        }

        function togglePasswordVisibility(id) {
            let input = document.getElementById(id);
            let icon = document.querySelector(`#${id}-toggle i`);
            if (input.type === "password") {
                input.type = "text";
                icon.classList.remove("bi-eye");
                icon.classList.add("bi-eye-slash");
            } else {
                input.type = "password";
                icon.classList.remove("bi-eye-slash");
                icon.classList.add("bi-eye");
            }
        }
    </script>
</head>
<body class="d-flex justify-content-center align-items-center vh-100 p-3" 
    style="background: url('/images/background.jpeg') no-repeat center center fixed; background-size: cover;">
    <div class="container bg-white p-4 rounded shadow-lg text-center" style="max-width: 400px; opacity: 0.95;">
        <img src="images/logo.png" alt="Logo" class="img-fluid mb-2" style="width: 160px;">
        <h2 class="text-dark fw-bold">Forgot Password</h2>
        
        @if(session('error'))
            <p class="text-danger">{{ session('error') }}</p>
        @endif
        @if(session('success'))
            <p class="text-success">{{ session('success') }}</p>
        @endif

        <form action="{{ route('password.reset') }}" method="POST">
            @csrf
            <div class="mb-3 text-start">
                <label class="form-label fw-bold text-dark">Username</label>
                <input type="text" class="form-control border-0 shadow-none bg-light" name="username" required value="{{ old('username') }}">
                @error('username')<p class="text-danger small mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="mb-3 text-start">
                <label class="form-label fw-bold text-dark">Security Question</label>
                <select name="security_question" class="form-select border-0 shadow-none bg-light">
                    @foreach($securityQuestions as $question)
                        <option value="{{ $question->question }}">{{ $question->question }}</option>
                    @endforeach
                </select>
                @error('security_question')<p class="text-danger small mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="mb-3 text-start">
                <label class="form-label fw-bold text-dark">Security Answer</label>
                <input type="text" class="form-control border-0 shadow-none bg-light" name="security_answer" required value="{{ old('security_answer') }}">
                @error('security_answer')<p class="text-danger small mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="mb-3 text-start">
                <label class="form-label fw-bold text-dark">New Password</label>
                <div class="input-group">
                    <input type="password" class="form-control border-0 shadow-none bg-light" id="password" name="password" required oninput="validatePassword()">
                    <span class="input-group-text bg-light border-0" id="password-toggle" onclick="togglePasswordVisibility('password')">
                        <i class="bi bi-eye"></i>
                    </span>
                </div>
                <p class="text-danger small mt-1" id="passwordError" style="display: none;">Password must be 6+ characters, 1 uppercase, 1 lowercase, 1 number, 1 symbol.</p>
                @error('password')<p class="text-danger small mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="mb-3 text-start">
                <label class="form-label fw-bold text-dark">Confirm Password</label>
                <div class="input-group">
                    <input type="password" class="form-control border-0 shadow-none bg-light" id="confirm_password" name="password_confirmation" required oninput="checkPasswordsMatch()">
                    <span class="input-group-text bg-light border-0" id="confirm_password-toggle" onclick="togglePasswordVisibility('confirm_password')">
                        <i class="bi bi-eye"></i>
                    </span>
                </div>
                <p class="text-danger small mt-1" id="confirmPasswordError" style="display: none;">Passwords do not match.</p>
                @error('password_confirmation')<p class="text-danger small mt-1">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn-primary w-100" type="submit">Reset Password</button>
        </form>

        <div class="mt-3">
            <a href="{{ route('login') }}" class="text-primary text-decoration-none">Login</a> |
            <a href="{{ route('register') }}" class="text-primary text-decoration-none">Register</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>