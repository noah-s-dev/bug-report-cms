<?php
require_once 'config/config.php';

// Require login
requireLogin();

$user = new User();
$bugReport = new BugReport();
$currentUser = $user->getCurrentUser();

// Get filters from URL
$filters = [
    'search' => sanitizeInput($_GET['search'] ?? ''),
    'severity' => sanitizeInput($_GET['severity'] ?? ''),
    'status' => sanitizeInput($_GET['status'] ?? ''),
    'priority' => sanitizeInput($_GET['priority'] ?? ''),
    'date_from' => sanitizeInput($_GET['date_from'] ?? ''),
    'date_to' => sanitizeInput($_GET['date_to'] ?? ''),
];

// Remove empty filters
$filters = array_filter($filters);

// Get current page
$page = max(1, intval($_GET['page'] ?? 1));

// Get bug reports
$result = $bugReport->getAll($filters, $page);
$bugs = $result['bugs'];
$totalPages = $result['total_pages'];
$total = $result['total'];

// Get statistics
$stats = $bugReport->getStatistics();

// Build filter URL for pagination
$filterParams = array_filter($_GET, function($key) {
    return $key !== 'page';
}, ARRAY_FILTER_USE_KEY);
$filterUrl = !empty($filterParams) ? '?' . http_build_query($filterParams) : '?';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <h1><?php echo APP_NAME; ?></h1>
            </div>
            <div class="nav-menu">
                <a href="index.php" class="nav-link <?php echo isActivePage('index.php'); ?>">Dashboard</a>
                <a href="create_bug.php" class="nav-link <?php echo isActivePage('create_bug.php'); ?>">Report Bug</a>
                <?php if ($user->hasPermission('admin')): ?>
                    <a href="users.php" class="nav-link <?php echo isActivePage('users.php'); ?>">Users</a>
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
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Bugs</h3>
                <div class="stat-number"><?php echo $stats['total']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Open</h3>
                <div class="stat-number"><?php echo $stats['by_status']['open'] ?? 0; ?></div>
            </div>
            <div class="stat-card">
                <h3>In Progress</h3>
                <div class="stat-number"><?php echo $stats['by_status']['in_progress'] ?? 0; ?></div>
            </div>
            <div class="stat-card">
                <h3>Recent (7 days)</h3>
                <div class="stat-number"><?php echo $stats['recent']; ?></div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-section">
            <h2>Bug Reports</h2>
            <form method="GET" class="filters-form">
                <div class="filter-row">
                    <div class="filter-group">
                        <input 
                            type="text" 
                            name="search" 
                            placeholder="Search title or description..." 
                            value="<?php echo sanitizeInput($_GET['search'] ?? ''); ?>"
                        >
                    </div>
                    <div class="filter-group">
                        <select name="severity">
                            <option value="">All Severities</option>
                            <?php foreach (BUG_SEVERITIES as $severity): ?>
                                <option value="<?php echo $severity; ?>" 
                                    <?php echo ($_GET['severity'] ?? '') === $severity ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($severity); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <select name="status">
                            <option value="">All Statuses</option>
                            <?php foreach (BUG_STATUSES as $status): ?>
                                <option value="<?php echo $status; ?>" 
                                    <?php echo ($_GET['status'] ?? '') === $status ? 'selected' : ''; ?>>
                                    <?php echo ucfirst(str_replace('_', ' ', $status)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <select name="priority">
                            <option value="">All Priorities</option>
                            <?php foreach (BUG_PRIORITIES as $priority): ?>
                                <option value="<?php echo $priority; ?>" 
                                    <?php echo ($_GET['priority'] ?? '') === $priority ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($priority); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="filter-row">
                    <div class="filter-group">
                        <input 
                            type="date" 
                            name="date_from" 
                            placeholder="From date"
                            value="<?php echo sanitizeInput($_GET['date_from'] ?? ''); ?>"
                        >
                    </div>
                    <div class="filter-group">
                        <input 
                            type="date" 
                            name="date_to" 
                            placeholder="To date"
                            value="<?php echo sanitizeInput($_GET['date_to'] ?? ''); ?>"
                        >
                    </div>
                    <div class="filter-group">
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <a href="index.php" class="btn btn-secondary">Clear</a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Bug Reports Table -->
        <div class="table-section">
            <div class="table-header">
                <h3>Bug Reports (<?php echo $total; ?> total)</h3>
                <a href="create_bug.php" class="btn btn-primary">Report New Bug</a>
            </div>
            
            <?php if (empty($bugs)): ?>
                <div class="empty-state">
                    <p>No bug reports found.</p>
                    <a href="create_bug.php" class="btn btn-primary">Report Your First Bug</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="bugs-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Severity</th>
                                <th>Status</th>
                                <th>Priority</th>
                                <th>Reporter</th>
                                <th>Assigned To</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bugs as $bug): ?>
                                <tr>
                                    <td>#<?php echo $bug['id']; ?></td>
                                    <td>
                                        <a href="view_bug.php?id=<?php echo $bug['id']; ?>" class="bug-title">
                                            <?php echo sanitizeInput($bug['title']); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo getSeverityClass($bug['severity']); ?>">
                                            <?php echo ucfirst($bug['severity']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo getStatusClass($bug['status']); ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $bug['status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo getPriorityClass($bug['priority']); ?>">
                                            <?php echo ucfirst($bug['priority']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo sanitizeInput($bug['reported_by_name']); ?></td>
                                    <td><?php echo $bug['assigned_to_name'] ? sanitizeInput($bug['assigned_to_name']) : 'Unassigned'; ?></td>
                                    <td><?php echo formatDate($bug['created_at'], 'M j, Y'); ?></td>
                                    <td class="actions">
                                        <a href="view_bug.php?id=<?php echo $bug['id']; ?>" class="btn btn-sm btn-info">View</a>
                                        <?php if ($user->hasPermission('manage_bugs') || $bug['reported_by'] == $currentUser['id']): ?>
                                            <a href="edit_bug.php?id=<?php echo $bug['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                        <?php endif; ?>
                                        <?php if ($user->hasPermission('admin')): ?>
                                            <a href="delete_bug.php?id=<?php echo $bug['id']; ?>" 
                                               class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Are you sure you want to delete this bug report?')">Delete</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination-wrapper">
                        <?php echo generatePagination($page, $totalPages, $filterUrl); ?>
                    </div>
                <?php endif; ?>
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

