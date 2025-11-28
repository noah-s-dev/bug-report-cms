<?php
require_once 'config/config.php';

// Require login and admin permission
requireLogin();
requirePermission('admin');

$bugReport = new BugReport();

// Get bug ID from URL
$bugId = intval($_GET['id'] ?? 0);

if ($bugId <= 0) {
    setFlashMessage('error', 'Invalid bug report ID.');
    redirect('index.php');
}

// Get bug details for confirmation
$bug = $bugReport->getById($bugId);

if (!$bug) {
    setFlashMessage('error', 'Bug report not found.');
    redirect('index.php');
}

// Handle deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid security token. Please try again.');
        redirect('view_bug.php?id=' . $bugId);
    }
    
    $result = $bugReport->delete($bugId);
    
    if ($result['success']) {
        setFlashMessage('success', 'Bug report deleted successfully.');
        redirect('index.php');
    } else {
        setFlashMessage('error', implode(', ', $result['errors']));
        redirect('view_bug.php?id=' . $bugId);
    }
}

// If GET request, show confirmation page
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Bug #<?php echo $bug['id']; ?> - <?php echo APP_NAME; ?></title>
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
                <a href="users.php" class="nav-link">Users</a>
                <div class="nav-dropdown">
                    <span class="nav-link"><?php echo sanitizeInput($user->getCurrentUser()['full_name']); ?> ▼</span>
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
            <h1>Delete Bug Report</h1>
        </div>

        <div class="confirmation-card">
            <div class="alert alert-warning">
                <h3>⚠️ Confirm Deletion</h3>
                <p>Are you sure you want to delete this bug report? This action cannot be undone.</p>
            </div>

            <div class="bug-summary">
                <h4>Bug #<?php echo $bug['id']; ?>: <?php echo sanitizeInput($bug['title']); ?></h4>
                <div class="bug-meta">
                    <span class="badge <?php echo getSeverityClass($bug['severity']); ?>">
                        <?php echo ucfirst($bug['severity']); ?>
                    </span>
                    <span class="badge <?php echo getStatusClass($bug['status']); ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $bug['status'])); ?>
                    </span>
                    <span>Reported by: <?php echo sanitizeInput($bug['reported_by_name']); ?></span>
                    <span>Created: <?php echo formatDate($bug['created_at'], 'M j, Y'); ?></span>
                </div>
                <div class="bug-description">
                    <?php echo truncateText(sanitizeInput($bug['description']), 200); ?>
                </div>
            </div>

            <form method="POST" class="confirmation-form">
                <?php echo getCSRFTokenField(); ?>
                <div class="form-actions">
                    <button type="submit" class="btn btn-danger">Yes, Delete Bug Report</button>
                    <a href="view_bug.php?id=<?php echo $bug['id']; ?>" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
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

