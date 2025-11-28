<?php
/**
 * Utility Functions
 * Common functions used throughout the application
 */

/**
 * Sanitize input data
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to a page
 */
function redirect($url) {
    // If URL is already absolute, use it as is
    if (preg_match('/^https?:\/\//', $url)) {
        header("Location: $url");
        exit();
    }
    
    // Construct absolute URL using BASE_URL
    // Remove any leading slash from $url to avoid double slashes
    $url = ltrim($url, '/');
    $baseUrl = rtrim(BASE_URL, '/');
    $fullUrl = $baseUrl . '/' . $url;
    
    header("Location: $fullUrl");
    exit();
}

/**
 * Check if user is logged in, redirect if not
 */
function requireLogin() {
    $user = new User();
    if (!$user->isLoggedIn()) {
        redirect('login.php');
    }
}

/**
 * Check if user has permission, redirect if not
 */
function requirePermission($permission) {
    $user = new User();
    if (!$user->hasPermission($permission)) {
        redirect('index.php?error=access_denied');
    }
}

/**
 * Format date for display
 */
function formatDate($date, $format = 'Y-m-d H:i:s') {
    if (empty($date)) {
        return 'N/A';
    }
    return date($format, strtotime($date));
}

/**
 * Get severity badge class
 */
function getSeverityClass($severity) {
    switch ($severity) {
        case 'critical':
            return 'badge-critical';
        case 'high':
            return 'badge-high';
        case 'medium':
            return 'badge-medium';
        case 'low':
            return 'badge-low';
        default:
            return 'badge-default';
    }
}

/**
 * Get status badge class
 */
function getStatusClass($status) {
    switch ($status) {
        case 'open':
            return 'badge-open';
        case 'in_progress':
            return 'badge-progress';
        case 'resolved':
            return 'badge-resolved';
        case 'closed':
            return 'badge-closed';
        default:
            return 'badge-default';
    }
}

/**
 * Get priority badge class
 */
function getPriorityClass($priority) {
    switch ($priority) {
        case 'high':
            return 'badge-high';
        case 'medium':
            return 'badge-medium';
        case 'low':
            return 'badge-low';
        default:
            return 'badge-default';
    }
}

/**
 * Generate pagination links
 */
function generatePagination($currentPage, $totalPages, $baseUrl) {
    $pagination = '';
    
    if ($totalPages <= 1) {
        return $pagination;
    }
    
    $pagination .= '<nav aria-label="Page navigation"><ul class="pagination">';
    
    // Previous button
    if ($currentPage > 1) {
        $prevPage = $currentPage - 1;
        $pagination .= "<li class='page-item'><a class='page-link' href='{$baseUrl}&page={$prevPage}'>Previous</a></li>";
    } else {
        $pagination .= "<li class='page-item disabled'><span class='page-link'>Previous</span></li>";
    }
    
    // Page numbers
    $start = max(1, $currentPage - 2);
    $end = min($totalPages, $currentPage + 2);
    
    if ($start > 1) {
        $pagination .= "<li class='page-item'><a class='page-link' href='{$baseUrl}&page=1'>1</a></li>";
        if ($start > 2) {
            $pagination .= "<li class='page-item disabled'><span class='page-link'>...</span></li>";
        }
    }
    
    for ($i = $start; $i <= $end; $i++) {
        if ($i == $currentPage) {
            $pagination .= "<li class='page-item active'><span class='page-link'>{$i}</span></li>";
        } else {
            $pagination .= "<li class='page-item'><a class='page-link' href='{$baseUrl}&page={$i}'>{$i}</a></li>";
        }
    }
    
    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            $pagination .= "<li class='page-item disabled'><span class='page-link'>...</span></li>";
        }
        $pagination .= "<li class='page-item'><a class='page-link' href='{$baseUrl}&page={$totalPages}'>{$totalPages}</a></li>";
    }
    
    // Next button
    if ($currentPage < $totalPages) {
        $nextPage = $currentPage + 1;
        $pagination .= "<li class='page-item'><a class='page-link' href='{$baseUrl}&page={$nextPage}'>Next</a></li>";
    } else {
        $pagination .= "<li class='page-item disabled'><span class='page-link'>Next</span></li>";
    }
    
    $pagination .= '</ul></nav>';
    
    return $pagination;
}

/**
 * Display flash messages
 */
function displayFlashMessages() {
    $messages = '';
    
    if (isset($_SESSION['success'])) {
        $messages .= "<div class='alert alert-success'>" . sanitizeInput($_SESSION['success']) . "</div>";
        unset($_SESSION['success']);
    }
    
    if (isset($_SESSION['error'])) {
        $messages .= "<div class='alert alert-error'>" . sanitizeInput($_SESSION['error']) . "</div>";
        unset($_SESSION['error']);
    }
    
    if (isset($_SESSION['info'])) {
        $messages .= "<div class='alert alert-info'>" . sanitizeInput($_SESSION['info']) . "</div>";
        unset($_SESSION['info']);
    }
    
    return $messages;
}

/**
 * Set flash message
 */
function setFlashMessage($type, $message) {
    $_SESSION[$type] = $message;
}

/**
 * Validate CSRF token
 */
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Get CSRF token input field
 */
function getCSRFTokenField() {
    $token = generateCSRFToken();
    return "<input type='hidden' name='csrf_token' value='{$token}'>";
}

/**
 * Truncate text
 */
function truncateText($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . $suffix;
}

/**
 * Check if current page is active
 */
function isActivePage($page) {
    $currentPage = basename($_SERVER['PHP_SELF']);
    return $currentPage === $page ? 'active' : '';
}

/**
 * Get user role display name
 */
function getRoleDisplayName($role) {
    switch ($role) {
        case 'admin':
            return 'Administrator';
        case 'tester':
            return 'Tester';
        case 'user':
            return 'User';
        default:
            return ucfirst($role);
    }
}
?>

