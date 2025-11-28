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

if (!$canEdit) {
    setFlashMessage('error', 'You do not have permission to edit this bug report.');
    redirect('view_bug.php?id=' . $bugId);
}

$errors = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $data = [
            'title' => sanitizeInput($_POST['title'] ?? ''),
            'description' => sanitizeInput($_POST['description'] ?? ''),
            'severity' => sanitizeInput($_POST['severity'] ?? ''),
            'status' => sanitizeInput($_POST['status'] ?? ''),
            'priority' => sanitizeInput($_POST['priority'] ?? ''),
            'steps_to_reproduce' => sanitizeInput($_POST['steps_to_reproduce'] ?? ''),
            'expected_result' => sanitizeInput($_POST['expected_result'] ?? ''),
            'actual_result' => sanitizeInput($_POST['actual_result'] ?? ''),
            'environment' => sanitizeInput($_POST['environment'] ?? ''),
            'browser' => sanitizeInput($_POST['browser'] ?? ''),
            'os' => sanitizeInput($_POST['os'] ?? '')
        ];
        
        // Only admins and testers can change assignment and status
        if ($user->hasPermission('manage_bugs')) {
            $data['assigned_to'] = !empty($_POST['assigned_to']) ? intval($_POST['assigned_to']) : null;
        } else {
            // Regular users can't change status or assignment
            $data['status'] = $bug['status'];
            $data['assigned_to'] = $bug['assigned_to'];
        }
        
        $result = $bugReport->update($bugId, $data);
        
        if ($result['success']) {
            setFlashMessage('success', $result['message']);
            redirect('view_bug.php?id=' . $bugId);
        } else {
            $errors = $result['errors'];
        }
    }
} else {
    // Pre-populate form with existing data
    $_POST = $bug;
}

// Get all users for assignment dropdown (if user has permission)
$allUsers = [];
if ($user->hasPermission('manage_bugs')) {
    $allUsers = $user->getAllUsers();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Bug #<?php echo $bug['id']; ?> - <?php echo APP_NAME; ?></title>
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
            <h1>Edit Bug #<?php echo $bug['id']; ?></h1>
            <div>
                <a href="view_bug.php?id=<?php echo $bug['id']; ?>" class="btn btn-info">← View Bug</a>
                <a href="index.php" class="btn btn-secondary">Dashboard</a>
            </div>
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

        <form method="POST" class="bug-form">
            <?php echo getCSRFTokenField(); ?>
            
            <div class="form-section">
                <h3>Basic Information</h3>
                
                <div class="form-group">
                    <label for="title">Bug Title *</label>
                    <input 
                        type="text" 
                        id="title" 
                        name="title" 
                        value="<?php echo sanitizeInput($_POST['title'] ?? ''); ?>"
                        required 
                        placeholder="Brief description of the bug"
                        maxlength="200"
                    >
                </div>
                
                <div class="form-group">
                    <label for="description">Description *</label>
                    <textarea 
                        id="description" 
                        name="description" 
                        required 
                        rows="4"
                        placeholder="Detailed description of the bug"
                    ><?php echo sanitizeInput($_POST['description'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="severity">Severity *</label>
                        <select id="severity" name="severity" required>
                            <?php foreach (BUG_SEVERITIES as $severity): ?>
                                <option value="<?php echo $severity; ?>" 
                                    <?php echo ($_POST['severity'] ?? '') === $severity ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($severity); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <?php if ($user->hasPermission('manage_bugs')): ?>
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status">
                                <?php foreach (BUG_STATUSES as $status): ?>
                                    <option value="<?php echo $status; ?>" 
                                        <?php echo ($_POST['status'] ?? '') === $status ? 'selected' : ''; ?>>
                                        <?php echo ucfirst(str_replace('_', ' ', $status)); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label for="priority">Priority</label>
                        <select id="priority" name="priority">
                            <?php foreach (BUG_PRIORITIES as $priority): ?>
                                <option value="<?php echo $priority; ?>" 
                                    <?php echo ($_POST['priority'] ?? '') === $priority ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($priority); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <?php if ($user->hasPermission('manage_bugs')): ?>
                        <div class="form-group">
                            <label for="assigned_to">Assign To</label>
                            <select id="assigned_to" name="assigned_to">
                                <option value="">Unassigned</option>
                                <?php foreach ($allUsers as $assignUser): ?>
                                    <option value="<?php echo $assignUser['id']; ?>" 
                                        <?php echo ($_POST['assigned_to'] ?? '') == $assignUser['id'] ? 'selected' : ''; ?>>
                                        <?php echo sanitizeInput($assignUser['full_name']); ?> (<?php echo sanitizeInput($assignUser['username']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="form-section">
                <h3>Reproduction Details</h3>
                
                <div class="form-group">
                    <label for="steps_to_reproduce">Steps to Reproduce</label>
                    <textarea 
                        id="steps_to_reproduce" 
                        name="steps_to_reproduce" 
                        rows="4"
                        placeholder="1. Go to...&#10;2. Click on...&#10;3. Enter..."
                    ><?php echo sanitizeInput($_POST['steps_to_reproduce'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="expected_result">Expected Result</label>
                    <textarea 
                        id="expected_result" 
                        name="expected_result" 
                        rows="3"
                        placeholder="What should happen?"
                    ><?php echo sanitizeInput($_POST['expected_result'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="actual_result">Actual Result</label>
                    <textarea 
                        id="actual_result" 
                        name="actual_result" 
                        rows="3"
                        placeholder="What actually happened?"
                    ><?php echo sanitizeInput($_POST['actual_result'] ?? ''); ?></textarea>
                </div>
            </div>
            
            <div class="form-section">
                <h3>Environment Information</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="environment">Environment</label>
                        <input 
                            type="text" 
                            id="environment" 
                            name="environment" 
                            value="<?php echo sanitizeInput($_POST['environment'] ?? ''); ?>"
                            placeholder="e.g., Production, Staging, Development"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="browser">Browser</label>
                        <input 
                            type="text" 
                            id="browser" 
                            name="browser" 
                            value="<?php echo sanitizeInput($_POST['browser'] ?? ''); ?>"
                            placeholder="e.g., Chrome 96.0, Firefox 95.0"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="os">Operating System</label>
                        <input 
                            type="text" 
                            id="os" 
                            name="os" 
                            value="<?php echo sanitizeInput($_POST['os'] ?? ''); ?>"
                            placeholder="e.g., Windows 10, macOS 12.0, Ubuntu 20.04"
                        >
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Update Bug Report</button>
                <a href="view_bug.php?id=<?php echo $bug['id']; ?>" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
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

