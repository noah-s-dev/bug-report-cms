<?php
require_once 'config/config.php';

// Require login
requireLogin();

$user = new User();
$currentUser = $user->getCurrentUser();

// Check if user has admin permission
if (!$user->hasPermission('admin')) {
    setFlashMessage('error', 'Access denied. Admin permission required.');
    redirect('index.php');
}

$db = new Database();
$message = '';
$error = '';

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = intval($_POST['user_id'] ?? 0);
    
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        switch ($action) {
            case 'toggle_status':
                $sql = "UPDATE users SET is_active = NOT is_active WHERE id = ?";
                $result = $db->execute($sql, [$userId]);
                if ($result > 0) {
                    $message = 'User status updated successfully.';
                } else {
                    $error = 'Failed to update user status.';
                }
                break;
                
            case 'delete_user':
                // Don't allow admin to delete themselves
                if ($userId === $currentUser['id']) {
                    $error = 'You cannot delete your own account.';
                } else {
                    $sql = "DELETE FROM users WHERE id = ?";
                    $result = $db->execute($sql, [$userId]);
                    if ($result > 0) {
                        $message = 'User deleted successfully.';
                    } else {
                        $error = 'Failed to delete user.';
                    }
                }
                break;
                
            case 'update_role':
                $newRole = $_POST['new_role'] ?? '';
                if (in_array($newRole, ['admin', 'tester', 'user'])) {
                    $sql = "UPDATE users SET role = ? WHERE id = ?";
                    $result = $db->execute($sql, [$newRole, $userId]);
                    if ($result > 0) {
                        $message = 'User role updated successfully.';
                    } else {
                        $error = 'Failed to update user role.';
                    }
                } else {
                    $error = 'Invalid role specified.';
                }
                break;
        }
    }
}

// Get all users
$sql = "SELECT id, username, email, full_name, role, is_active, created_at FROM users ORDER BY created_at DESC";
$users = $db->fetchAll($sql);

// Get user statistics
$stats = [
    'total' => count($users),
    'active' => count(array_filter($users, fn($u) => $u['is_active'])),
    'admins' => count(array_filter($users, fn($u) => $u['role'] === 'admin')),
    'testers' => count(array_filter($users, fn($u) => $u['role'] === 'tester')),
    'users' => count(array_filter($users, fn($u) => $u['role'] === 'user'))
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - <?php echo APP_NAME; ?></title>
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
                <a href="users.php" class="nav-link active">Users</a>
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
        <?php echo displayFlashMessages(); ?>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-success"><?php echo sanitizeInput($message); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?php echo sanitizeInput($error); ?></div>
        <?php endif; ?>
        
        <div class="page-header">
            <h1>User Management</h1>
            <div class="header-actions">
                <a href="register.php" class="btn btn-primary">Add New User</a>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Users</h3>
                <div class="stat-number"><?php echo $stats['total']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Active Users</h3>
                <div class="stat-number"><?php echo $stats['active']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Administrators</h3>
                <div class="stat-number"><?php echo $stats['admins']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Testers</h3>
                <div class="stat-number"><?php echo $stats['testers']; ?></div>
            </div>
        </div>
        
        <!-- Users Table -->
        <div class="table-section">
            <div class="table-header">
                <h3>All Users (<?php echo $stats['total']; ?> total)</h3>
            </div>
            
            <?php if (empty($users)): ?>
                <div class="empty-state">
                    <p>No users found.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="bugs-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $userData): ?>
                                <tr>
                                    <td>#<?php echo $userData['id']; ?></td>
                                    <td>
                                        <strong><?php echo sanitizeInput($userData['username']); ?></strong>
                                        <?php if ($userData['id'] === $currentUser['id']): ?>
                                            <span class="badge badge-info">You</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo sanitizeInput($userData['full_name']); ?></td>
                                    <td><?php echo sanitizeInput($userData['email']); ?></td>
                                    <td>
                                        <span class="badge <?php echo getRoleClass($userData['role']); ?>">
                                            <?php echo ucfirst($userData['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $userData['is_active'] ? 'badge-success' : 'badge-danger'; ?>">
                                            <?php echo $userData['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo formatDate($userData['created_at'], 'M j, Y'); ?></td>
                                    <td class="actions">
                                        <?php if ($userData['id'] !== $currentUser['id']): ?>
                                            <!-- Toggle Status -->
                                            <form method="POST" style="display: inline;">
                                                <?php echo getCSRFTokenField(); ?>
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="user_id" value="<?php echo $userData['id']; ?>">
                                                <button type="submit" class="btn btn-sm <?php echo $userData['is_active'] ? 'btn-warning' : 'btn-success'; ?>">
                                                    <?php echo $userData['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                </button>
                                            </form>
                                            
                                            <!-- Change Role -->
                                            <form method="POST" style="display: inline;">
                                                <?php echo getCSRFTokenField(); ?>
                                                <input type="hidden" name="action" value="update_role">
                                                <input type="hidden" name="user_id" value="<?php echo $userData['id']; ?>">
                                                <select name="new_role" onchange="this.form.submit()" class="form-select-sm">
                                                    <option value="user" <?php echo $userData['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                                    <option value="tester" <?php echo $userData['role'] === 'tester' ? 'selected' : ''; ?>>Tester</option>
                                                    <option value="admin" <?php echo $userData['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                                </select>
                                            </form>
                                            
                                            <!-- Delete User -->
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                                                <?php echo getCSRFTokenField(); ?>
                                                <input type="hidden" name="action" value="delete_user">
                                                <input type="hidden" name="user_id" value="<?php echo $userData['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted">Current user</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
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
