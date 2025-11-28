<?php
/**
 * BugReport Class
 * Handles bug report creation, management, and retrieval
 */

class BugReport {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Create a new bug report
     */
    public function create($data) {
        try {
            // Validate required fields
            $errors = $this->validateBugReport($data);
            if (!empty($errors)) {
                return ['success' => false, 'errors' => $errors];
            }
            
            $sql = "INSERT INTO bug_reports (
                title, description, severity, status, priority, reported_by, assigned_to,
                steps_to_reproduce, expected_result, actual_result, environment, browser, os
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $params = [
                $data['title'],
                $data['description'],
                $data['severity'],
                $data['status'] ?? 'open',
                $data['priority'] ?? 'medium',
                $data['reported_by'],
                $data['assigned_to'] ?? null,
                $data['steps_to_reproduce'] ?? '',
                $data['expected_result'] ?? '',
                $data['actual_result'] ?? '',
                $data['environment'] ?? '',
                $data['browser'] ?? '',
                $data['os'] ?? ''
            ];
            
            $result = $this->db->execute($sql, $params);
            
            if ($result > 0) {
                $bugId = $this->db->lastInsertId();
                return ['success' => true, 'bug_id' => $bugId, 'message' => 'Bug report created successfully'];
            } else {
                return ['success' => false, 'errors' => ['Failed to create bug report']];
            }
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['Error creating bug report: ' . $e->getMessage()]];
        }
    }
    
    /**
     * Update an existing bug report
     */
    public function update($bugId, $data) {
        try {
            // Check if bug exists
            $existingBug = $this->getById($bugId);
            if (!$existingBug) {
                return ['success' => false, 'errors' => ['Bug report not found']];
            }
            
            // Validate data
            $errors = $this->validateBugReport($data, true);
            if (!empty($errors)) {
                return ['success' => false, 'errors' => $errors];
            }
            
            $sql = "UPDATE bug_reports SET 
                title = ?, description = ?, severity = ?, status = ?, priority = ?, 
                assigned_to = ?, steps_to_reproduce = ?, expected_result = ?, 
                actual_result = ?, environment = ?, browser = ?, os = ?,
                resolved_at = ?
                WHERE id = ?";
            
            // Set resolved_at if status is resolved or closed
            $resolvedAt = null;
            if (in_array($data['status'], ['resolved', 'closed']) && 
                !in_array($existingBug['status'], ['resolved', 'closed'])) {
                $resolvedAt = date('Y-m-d H:i:s');
            } elseif (!in_array($data['status'], ['resolved', 'closed'])) {
                $resolvedAt = null;
            } else {
                $resolvedAt = $existingBug['resolved_at'];
            }
            
            $params = [
                $data['title'],
                $data['description'],
                $data['severity'],
                $data['status'],
                $data['priority'],
                $data['assigned_to'] ?? null,
                $data['steps_to_reproduce'] ?? '',
                $data['expected_result'] ?? '',
                $data['actual_result'] ?? '',
                $data['environment'] ?? '',
                $data['browser'] ?? '',
                $data['os'] ?? '',
                $resolvedAt,
                $bugId
            ];
            
            $result = $this->db->execute($sql, $params);
            
            if ($result > 0) {
                return ['success' => true, 'message' => 'Bug report updated successfully'];
            } else {
                return ['success' => false, 'errors' => ['No changes made to bug report']];
            }
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['Error updating bug report: ' . $e->getMessage()]];
        }
    }
    
    /**
     * Delete a bug report
     */
    public function delete($bugId) {
        try {
            $sql = "DELETE FROM bug_reports WHERE id = ?";
            $result = $this->db->execute($sql, [$bugId]);
            
            if ($result > 0) {
                return ['success' => true, 'message' => 'Bug report deleted successfully'];
            } else {
                return ['success' => false, 'errors' => ['Bug report not found or already deleted']];
            }
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['Error deleting bug report: ' . $e->getMessage()]];
        }
    }
    
    /**
     * Get bug report by ID
     */
    public function getById($bugId) {
        $sql = "SELECT br.*, 
                       u1.full_name as reported_by_name, u1.username as reported_by_username,
                       u2.full_name as assigned_to_name, u2.username as assigned_to_username
                FROM bug_reports br
                LEFT JOIN users u1 ON br.reported_by = u1.id
                LEFT JOIN users u2 ON br.assigned_to = u2.id
                WHERE br.id = ?";
        
        return $this->db->fetch($sql, [$bugId]);
    }
    
    /**
     * Get all bug reports with pagination and filtering
     */
    public function getAll($filters = [], $page = 1, $perPage = null) {
        if ($perPage === null) {
            $perPage = BUGS_PER_PAGE;
        }
        
        $offset = ($page - 1) * $perPage;
        
        // Build WHERE clause
        $whereConditions = [];
        $params = [];
        
        if (!empty($filters['search'])) {
            $whereConditions[] = "(br.title LIKE ? OR br.description LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if (!empty($filters['severity'])) {
            $whereConditions[] = "br.severity = ?";
            $params[] = $filters['severity'];
        }
        
        if (!empty($filters['status'])) {
            $whereConditions[] = "br.status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['priority'])) {
            $whereConditions[] = "br.priority = ?";
            $params[] = $filters['priority'];
        }
        
        if (!empty($filters['reported_by'])) {
            $whereConditions[] = "br.reported_by = ?";
            $params[] = $filters['reported_by'];
        }
        
        if (!empty($filters['assigned_to'])) {
            $whereConditions[] = "br.assigned_to = ?";
            $params[] = $filters['assigned_to'];
        }
        
        if (!empty($filters['date_from'])) {
            $whereConditions[] = "DATE(br.created_at) >= ?";
            $params[] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $whereConditions[] = "DATE(br.created_at) <= ?";
            $params[] = $filters['date_to'];
        }
        
        $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
        
        // Get total count
        $countSql = "SELECT COUNT(*) as total FROM bug_reports br $whereClause";
        $totalResult = $this->db->fetch($countSql, $params);
        $total = $totalResult['total'];
        
        // Get paginated results
        $sql = "SELECT br.*, 
                       u1.full_name as reported_by_name, u1.username as reported_by_username,
                       u2.full_name as assigned_to_name, u2.username as assigned_to_username
                FROM bug_reports br
                LEFT JOIN users u1 ON br.reported_by = u1.id
                LEFT JOIN users u2 ON br.assigned_to = u2.id
                $whereClause
                ORDER BY br.created_at DESC
                LIMIT ? OFFSET ?";
        
        $params[] = $perPage;
        $params[] = $offset;
        
        $bugs = $this->db->fetchAll($sql, $params);
        
        return [
            'bugs' => $bugs,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total / $perPage)
        ];
    }
    
    /**
     * Get bug reports by user
     */
    public function getByUser($userId, $page = 1, $perPage = null) {
        return $this->getAll(['reported_by' => $userId], $page, $perPage);
    }
    
    /**
     * Get bug reports assigned to user
     */
    public function getAssignedToUser($userId, $page = 1, $perPage = null) {
        return $this->getAll(['assigned_to' => $userId], $page, $perPage);
    }
    
    /**
     * Get bug statistics
     */
    public function getStatistics() {
        $stats = [];
        
        // Total bugs
        $sql = "SELECT COUNT(*) as total FROM bug_reports";
        $result = $this->db->fetch($sql);
        $stats['total'] = $result['total'];
        
        // By status
        $sql = "SELECT status, COUNT(*) as count FROM bug_reports GROUP BY status";
        $statusResults = $this->db->fetchAll($sql);
        $stats['by_status'] = [];
        foreach ($statusResults as $row) {
            $stats['by_status'][$row['status']] = $row['count'];
        }
        
        // By severity
        $sql = "SELECT severity, COUNT(*) as count FROM bug_reports GROUP BY severity";
        $severityResults = $this->db->fetchAll($sql);
        $stats['by_severity'] = [];
        foreach ($severityResults as $row) {
            $stats['by_severity'][$row['severity']] = $row['count'];
        }
        
        // Recent bugs (last 7 days)
        $sql = "SELECT COUNT(*) as count FROM bug_reports WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $result = $this->db->fetch($sql);
        $stats['recent'] = $result['count'];
        
        return $stats;
    }
    
    /**
     * Validate bug report data
     */
    private function validateBugReport($data, $isUpdate = false) {
        $errors = [];
        
        if (empty($data['title']) || strlen(trim($data['title'])) < 5) {
            $errors[] = 'Title must be at least 5 characters long';
        }
        
        if (empty($data['description']) || strlen(trim($data['description'])) < 10) {
            $errors[] = 'Description must be at least 10 characters long';
        }
        
        if (empty($data['severity']) || !in_array($data['severity'], BUG_SEVERITIES)) {
            $errors[] = 'Invalid severity level';
        }
        
        if (!empty($data['status']) && !in_array($data['status'], BUG_STATUSES)) {
            $errors[] = 'Invalid status';
        }
        
        if (!empty($data['priority']) && !in_array($data['priority'], BUG_PRIORITIES)) {
            $errors[] = 'Invalid priority level';
        }
        
        if (!$isUpdate && empty($data['reported_by'])) {
            $errors[] = 'Reporter is required';
        }
        
        return $errors;
    }
}
?>

