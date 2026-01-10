<?php
session_start();
require_once '../database/database.php';

$db = new Database();
$pdo = $db->getConnection();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName  = trim($_POST['last_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';
    $role      = trim($_POST['role'] ?? '');

    if (!$firstName || !$lastName || !$email || !$password || !$confirm || !$role) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT user_id FROM user WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);

        if ($stmt->fetch()) {
            $error = 'Email already registered.';
        } else {
            // Create user
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("
                INSERT INTO user (first_name, last_name, email, password, role, created_at)
                VALUES (:first_name, :last_name, :email, :password, :role, NOW())
            ");

            $stmt->execute([
                'first_name' => $firstName,
                'last_name'  => $lastName,
                'email'      => $email,
                'password'   => $hashedPassword,
                'role'       => $role
            ]);

            // Redirect to login page on success
            header('Location: login.php?registered=1');
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-blue-50 to-blue-100 min-h-screen flex items-center justify-center p-4">

<div class="bg-white rounded-2xl shadow-2xl p-8 w-full max-w-md">
    <div class="text-center mb-6">
        <h1 class="text-3xl font-bold text-blue-600">Create Account</h1>
        <p class="text-gray-600">Nova Forge POS System</p>
    </div>

    <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm mb-4">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="space-y-4">
        <input type="text" name="first_name" placeholder="First Name" required
               class="w-full px-4 py-3 border rounded-lg">

        <input type="text" name="last_name" placeholder="Last Name" required
               class="w-full px-4 py-3 border rounded-lg">

        <input type="email" name="email" placeholder="Email Address" required
               class="w-full px-4 py-3 border rounded-lg">

        <!-- Password Field with Toggle -->
        <div class="relative">
            <input type="password" id="password" name="password" placeholder="Password (min 8 chars)" required
                class="w-full px-4 py-3 border rounded-lg pr-12">
            <button 
                type="button" 
                id="togglePassword"
                class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-blue-600 transition duration-200"
            >
                <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7
                        -1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
            </button>
        </div>

        <!-- Confirm Password Field with Toggle -->
        <div class="relative">
            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm Password" required
                class="w-full px-4 py-3 border rounded-lg pr-12">
            <button 
                type="button" 
                id="toggleConfirmPassword"
                class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-blue-600 transition duration-200"
            >
                <svg id="eyeIconConfirm" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7
                        -1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
            </button>
        </div>

        <select name="role" required class="w-full px-4 py-3 border rounded-lg">
            <option value="" disabled selected>Select Role</option>
            <option value="SuperAdmin">SuperAdmin</option>
            <option value="Admin">Admin</option>
            <option value="Employee">Employee</option>
        </select>

        <button type="submit"
                class="w-full bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700 transition">
            Register
        </button>
    </form>

    <div class="text-center mt-6">
        <a href="login.php"
           class="text-sm text-blue-600 hover:text-blue-800 font-medium">
            Already have an account? Log in
        </a>
    </div>
</div>

<script>
    // Toggle password visibility for Password field
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const eyeIcon = document.getElementById('eyeIcon');

    togglePassword.addEventListener('click', function () {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);

        if (type === 'text') {
            eyeIcon.innerHTML = `
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7
                a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878
                9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532
                7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953
                9.953 0 0112 5c4.478 0 8.268 2.943 9.543
                7a10.025 10.025 0 01-4.132 5.411m0
                0L21 21" />`;
        } else {
            eyeIcon.innerHTML = `
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478
                0 8.268 2.943 9.542 7-1.274 4.057-5.064
                7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />`;
        }
    });

    // Toggle password visibility for Confirm Password field
    const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
    const confirmPasswordInput = document.getElementById('confirm_password');
    const eyeIconConfirm = document.getElementById('eyeIconConfirm');

    toggleConfirmPassword.addEventListener('click', function () {
        const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        confirmPasswordInput.setAttribute('type', type);

        if (type === 'text') {
            eyeIconConfirm.innerHTML = `
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7
                a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878
                9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532
                7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953
                9.953 0 0112 5c4.478 0 8.268 2.943 9.543
                7a10.025 10.025 0 01-4.132 5.411m0
                0L21 21" />`;
        } else {
            eyeIconConfirm.innerHTML = `
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478
                0 8.268 2.943 9.542 7-1.274 4.057-5.064
                7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />`;
        }
    });
</script>

</body>
</html>