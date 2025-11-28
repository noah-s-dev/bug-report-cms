<?php
require_once 'config/config.php';

// Require login
requireLogin();

$user = new User();
$bugReport = new BugReport();
$currentUser = $user->getCurrentUser();

// Get bug ID from URL
$bugId = intval($_GET['id'] ?? 0);

if ($bugId <= 0) {
    setFlashMessage('error', 'Invalid bug report ID.');
    redirect('index.php');
}

// Get bug details
$bug = $bugReport->getById($bugId);

if (!$bug) {
    setFlashMessage('error', 'Bug report not found.');
    redirect('index.php');
}

// Check if user can edit this bug
$canEdit = $user->hasPermission('manage_bugs') || $bug['reported_by'] == $currentUser['id'];
$canDelete = $user->hasPermission('admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bug #<?php echo $bug['id']; ?> - <?php echo APP_NAME; ?></title>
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
        <?php echo displayFlashMessages(); ?>
        
        <div class="page-header">
            <div class="bug-header">
                <h1>Bug #<?php echo $bug['id']; ?>: <?php echo sanitizeInput($bug['title']); ?></h1>
                <div class="bug-badges">
                    <span class="badge <?php echo getSeverityClass($bug['severity']); ?>">
                        <?php echo ucfirst($bug['severity']); ?>
                    </span>
                    <span class="badge <?php echo getStatusClass($bug['status']); ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $bug['status'])); ?>
                    </span>
                    <span class="badge <?php echo getPriorityClass($bug['priority']); ?>">
                        <?php echo ucfirst($bug['priority']); ?> Priority
                    </span>
                </div>
            </div>
            <div class="bug-actions">
                <?php if ($canEdit): ?>
                    <a href="edit_bug.php?id=<?php echo $bug['id']; ?>" class="btn btn-warning">Edit Bug</a>
                <?php endif; ?>
                <?php if ($canDelete): ?>
                    <a href="delete_bug.php?id=<?php echo $bug['id']; ?>" 
                       class="btn btn-danger" 
                       onclick="return confirm('Are you sure you want to delete this bug report?')">Delete Bug</a>
                <?php endif; ?>
                <a href="index.php" class="btn btn-secondary">← Back to Dashboard</a>
            </div>
        </div>

        <div class="bug-details">
            <div class="bug-main">
                <div class="detail-section">
                    <h3>Description</h3>
                    <div class="detail-content">
                        <?php echo nl2br(sanitizeInput($bug['description'])); ?>
                    </div>
                </div>

                <?php if (!empty($bug['steps_to_reproduce'])): ?>
                    <div class="detail-section">
                        <h3>Steps to Reproduce</h3>
                        <div class="detail-content">
                            <?php echo nl2br(sanitizeInput($bug['steps_to_reproduce'])); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($bug['expected_result'])): ?>
                    <div class="detail-section">
                        <h3>Expected Result</h3>
                        <div class="detail-content">
                            <?php echo nl2br(sanitizeInput($bug['expected_result'])); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($bug['actual_result'])): ?>
                    <div class="detail-section">
                        <h3>Actual Result</h3>
                        <div class="detail-content">
                            <?php echo nl2br(sanitizeInput($bug['actual_result'])); ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="bug-sidebar">
                <div class="detail-section">
                    <h3>Bug Information</h3>
                    <div class="info-grid">
                        <div class="info-item">
                            <label>Bug ID:</label>
                            <span>#<?php echo $bug['id']; ?></span>
                        </div>
                        <div class="info-item">
                            <label>Status:</label>
                            <span class="badge <?php echo getStatusClass($bug['status']); ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $bug['status'])); ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <label>Severity:</label>
                            <span class="badge <?php echo getSeverityClass($bug['severity']); ?>">
                                <?php echo ucfirst($bug['severity']); ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <label>Priority:</label>
                            <span class="badge <?php echo getPriorityClass($bug['priority']); ?>">
                                <?php echo ucfirst($bug['priority']); ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <label>Reported By:</label>
                            <span><?php echo sanitizeInput($bug['reported_by_name']); ?></span>
                        </div>
                        <div class="info-item">
                            <label>Assigned To:</label>
                            <span><?php echo $bug['assigned_to_name'] ? sanitizeInput($bug['assigned_to_name']) : 'Unassigned'; ?></span>
                        </div>
                        <div class="info-item">
                            <label>Created:</label>
                            <span><?php echo formatDate($bug['created_at'], 'M j, Y g:i A'); ?></span>
                        </div>
                        <div class="info-item">
                            <label>Updated:</label>
                            <span><?php echo formatDate($bug['updated_at'], 'M j, Y g:i A'); ?></span>
                        </div>
                        <?php if ($bug['resolved_at']): ?>
                            <div class="info-item">
                                <label>Resolved:</label>
                                <span><?php echo formatDate($bug['resolved_at'], 'M j, Y g:i A'); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($bug['environment']) || !empty($bug['browser']) || !empty($bug['os'])): ?>
                    <div class="detail-section">
                        <h3>Environment</h3>
                        <div class="info-grid">
                            <?php if (!empty($bug['environment'])): ?>
                                <div class="info-item">
                                    <label>Environment:</label>
                                    <span><?php echo sanitizeInput($bug['environment']); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($bug['browser'])): ?>
                                <div class="info-item">
                                    <label>Browser:</label>
                                    <span><?php echo sanitizeInput($bug['browser']); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($bug['os'])): ?>
                                <div class="info-item">
                                    <label>OS:</label>
                                    <span><?php echo sanitizeInput($bug['os']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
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

