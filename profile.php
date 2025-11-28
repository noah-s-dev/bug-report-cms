<?php
require_once 'config/config.php';

// Require login
requireLogin();

$user = new User();
$currentUser = $user->getCurrentUser();

$errors = [];
$success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        // Validate CSRF token
        if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
            $errors[] = 'Invalid security token. Please try again.';
        } else {
            $email = sanitizeInput($_POST['email'] ?? '');
            $fullName = sanitizeInput($_POST['full_name'] ?? '');
            
            $result = $user->updateProfile($currentUser['id'], $email, $fullName);
            
            if ($result['success']) {
                $success = $result['message'];
                // Refresh current user data
                $currentUser = $user->getCurrentUser();
            } else {
                $errors[] = $result['error'];
            }
        }
    }
    
    // Handle password change
    if (isset($_POST['change_password'])) {
        // Validate CSRF token
        if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
            $errors[] = 'Invalid security token. Please try again.';
        } else {
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            
            if ($newPassword !== $confirmPassword) {
                $errors[] = 'New passwords do not match.';
            } else {
                $result = $user->changePassword($currentUser['id'], $currentPassword, $newPassword);
                
                if ($result['success']) {
                    $success = $result['message'];
                } else {
                    $errors[] = $result['error'];
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <h1><?php echo APP_NAME; ?></h1>
            </div>
            <div class="nav-menu">
                <a href="index.php" class="nav-link">Dashboard</a>
                <a href="create_bug.php" class="nav-link">Report Bug</a>
                <?php if ($user->hasPermission('admin')): ?>
                    <a href="users.php" class="nav-link">Users</a>
                <?php endif; ?>
                <div class="nav-dropdown">
                    <span class="nav-link"><?php echo sanitizeInput($currentUser['full_name']); ?> ▼</span>
                    <div class="dropdown-content">
                        <a href="profile.php">Profile</a>
                        <a href="logout.php">Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>My Profile</h1>
            <a href="index.php" class="btn btn-secondary">← Back to Dashboard</a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo sanitizeInput($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo sanitizeInput($success); ?></div>
        <?php endif; ?>

        <div class="profile-container">
            <!-- Profile Information -->
            <div class="form-section">
                <h3>Profile Information</h3>
                <form method="POST">
                    <?php echo getCSRFTokenField(); ?>
                    
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input 
                            type="text" 
                            id="username" 
                            value="<?php echo sanitizeInput($currentUser['username']); ?>"
                            disabled
                            style="background-color: #f9fafb; color: #6b7280;"
                        >
                        <small>Username cannot be changed</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            value="<?php echo sanitizeInput($currentUser['email']); ?>"
                            required
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input 
                            type="text" 
                            id="full_name" 
                            name="full_name" 
                            value="<?php echo sanitizeInput($currentUser['full_name']); ?>"
                            required
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="role">Role</label>
                        <input 
                            type="text" 
                            id="role" 
                            value="<?php echo getRoleDisplayName($currentUser['role']); ?>"
                            disabled
                            style="background-color: #f9fafb; color: #6b7280;"
                        >
                        <small>Role is assigned by administrators</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="created_at">Member Since</label>
                        <input 
                            type="text" 
                            id="created_at" 
                            value="<?php echo formatDate($currentUser['created_at'], 'F j, Y'); ?>"
                            disabled
                            style="background-color: #f9fafb; color: #6b7280;"
                        >
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
                    </div>
                </form>
            </div>

            <!-- Change Password -->
            <div class="form-section">
                <h3>Change Password</h3>
                <form method="POST">
                    <?php echo getCSRFTokenField(); ?>
                    
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input 
                            type="password" 
                            id="current_password" 
                            name="current_password" 
                            required
                            placeholder="Enter your current password"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input 
                            type="password" 
                            id="new_password" 
                            name="new_password" 
                            required
                            placeholder="Enter your new password"
                            minlength="<?php echo PASSWORD_MIN_LENGTH; ?>"
                        >
                        <small>Password must be at least <?php echo PASSWORD_MIN_LENGTH; ?> characters long</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            required
                            placeholder="Confirm your new password"
                            minlength="<?php echo PASSWORD_MIN_LENGTH; ?>"
                        >
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="change_password" class="btn btn-warning">Change Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (newPassword !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
    
    <!-- Copyright Footer -->
    <footer class="footer">
        <div class="text-center my-2">
            <div>
                <span>© 2025 .  </span>
                <span class="text- ">Developed by </span>
                <a href="https://rivertheme.com" class="fw-bold text-decoration-none" target="_blank" rel="noopener">RiverTheme</a>
            </div>
        </div>
    </footer>
</body>
</html>

