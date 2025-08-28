<?php
// Database connection
require_once('/home/davhowis/public_html/connect.php');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    $dashboard = match($_SESSION['role']) {
        'teacher' => 'lecturer_dashboard.php',
        'admin' => 'admin_dashboard.php',
        default => 'student_dashboard.php'
    };
    header("Location: $dashboard");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate input
    $username = str_replace(' ', '', filter_input(INPUT_POST, 'username', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        try {
            // Check user credentials
            $stmt = $conn->prepare("SELECT id, username, password, first_name, last_name, role FROM emsbm_users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Authentication successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['name'] = $user['first_name'] . ' ' . $user['last_name'];
                $_SESSION['role'] = $user['role'];
                
                // Redirect to appropriate dashboard
                $dashboard = match($user['role']) {
                    'teacher' => 'lecturer_dashboard.php',
                    'admin' => 'admin_dashboard.php',
                    default => 'student_dashboard.php'
                };
                header("Location: $dashboard");
                exit;
            } else {
                $error = 'Invalid username or password.';
            }
        } catch (PDOException $e) {
            error_log("Login Error: " . $e->getMessage());
            $error = 'Database error. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> ISI -EMSBM - Exam Facility Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }
        .gradient-bg {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
        }
        .card-shadow {
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
        }
        .input-focus {
            transition: all 0.2s ease;
        }
        .input-focus:focus {
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 bg-gray-50">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-xl card-shadow overflow-hidden border border-gray-100">
            <!-- Header Section -->
            <div class="gradient-bg p-8 text-white text-center border-b border-white/10">
                <div class="flex flex-col items-center justify-center">
                    <div class="bg-white/20 p-3 rounded-full mb-4">
                        <i data-lucide="trophy" class="w-6 h-6"></i>
                    </div>
                    <h1 class="text-2xl font-bold">EMSBM - ISI Exam Facility</h1>
                    <p class="mt-2 opacity-90 text-sm">Welcome back! Please sign in</p>
                </div>
            </div>
            
            <!-- Form Section -->
            <div class="p-8">
                <?php if ($error): ?>
                    <div class="mb-6 bg-red-50 text-red-700 p-4 rounded-lg flex items-start gap-3 border border-red-100">
                        <i data-lucide="alert-circle" class="w-5 h-5 mt-0.5 flex-shrink-0"></i>
                        <div><?php echo htmlspecialchars($error); ?></div>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="space-y-6" id="loginForm">
                    <!-- Username Field -->
                    <div class="space-y-2">
                        <label for="username" class="block text-sm font-medium text-gray-700">Username or Email</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                <i data-lucide="user" class="w-5 h-5"></i>
                            </span>
                            <input type="text" id="username" name="username" value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>" 
                                class="pl-10 w-full rounded-lg border border-gray-200 py-2.5 px-4 input-focus focus:border-indigo-500 focus:ring-0" 
                                placeholder="Enter your username or email" required>
                        </div>
                    </div>
                    
                    <!-- Password Field -->
                    <div class="space-y-2">
                        <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                <i data-lucide="lock" class="w-5 h-5"></i>
                            </span>
                            <input type="password" id="password" name="password" 
                                class="pl-10 w-full rounded-lg border border-gray-200 py-2.5 px-4 input-focus focus:border-indigo-500 focus:ring-0" 
                                placeholder="Enter your password" required>
                        </div>
                    </div>
                    
                    <!-- Remember Me & Forgot Password -->
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <input type="checkbox" id="remember" name="remember" 
                                class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                            <label for="remember" class="ml-2 block text-sm text-gray-700">Remember me</label>
                        </div>
                        <a href="forgot-password.php" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">Forgot password?</a>
                    </div>
                    
                    <!-- Submit Button -->
                    <button type="submit" 
                        class="w-full gradient-bg text-white py-3 px-4 rounded-lg font-medium hover:opacity-90 transition flex items-center justify-center gap-2 
                        focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                        <i data-lucide="log-in" class="w-5 h-5"></i>
                        Sign In
                    </button>
                </form>
                
                <!-- Registration Link -->
                <div class="mt-6 pt-6 border-t border-gray-100 text-center text-sm text-gray-600">
                    Don't have an account? 
                    <a href="register.php" class="text-indigo-600 hover:text-indigo-800 font-medium">Create one now</a>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Initialize Lucide icons
        document.addEventListener('DOMContentLoaded', function() {
            if (window.lucide) {
                lucide.createIcons();
            }
            
            // Add loading state to form submission
            document.getElementById('loginForm').addEventListener('submit', function() {
                const btn = this.querySelector('button[type="submit"]');
                btn.disabled = true;
                btn.innerHTML = '<i data-lucide="loader-circle" class="w-5 h-5 animate-spin"></i> Signing in...';
                if (window.lucide) lucide.createIcons();
            });
        });
    </script>
</body>
</html>