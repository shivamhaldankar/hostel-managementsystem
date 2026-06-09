<?php
/**
 * Update Complaint Status Action
 * Admin-only complaint workflow updates
 */

require_once '../config/config.php';

if (!$session->validateSession() || !$session->hasRole('admin')) {
    header('Location: ' . buildPortalUrl('../pages/' . portalLoginPage()));
    exit;
}

try {
    SecurityHelper::requirePostAction($session);

    if (empty($_POST['complaint_id']) || empty($_POST['status']) || empty($_POST['priority'])) {
        throw new Exception('Complaint, status, and priority are required');
    }

    $complaint_id = (int)$_POST['complaint_id'];
    $status = SecurityHelper::sanitizeString($_POST['status']);
    $priority = SecurityHelper::sanitizeString($_POST['priority']);
    $assigned_to = !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : null;
    $resolution_notes = trim($_POST['resolution_notes'] ?? '');

    $valid_statuses = ['open', 'in_progress', 'resolved', 'closed'];
    $valid_priorities = ['low', 'medium', 'high', 'urgent'];

    if (!in_array($status, $valid_statuses, true)) {
        throw new Exception('Invalid complaint status');
    }

    if (!in_array($priority, $valid_priorities, true)) {
        throw new Exception('Invalid complaint priority');
    }

    $existing = $db->getRow(
        "SELECT complaint_id, status, priority, assigned_to, resolution_notes FROM complaints WHERE complaint_id = ?",
        [$complaint_id],
        'i'
    );

    if (!$existing) {
        throw new Exception('Complaint not found');
    }

    if ($assigned_to !== null) {
        $assignee = $db->getRow(
            "SELECT user_id FROM users WHERE user_id = ? AND is_active = 1",
            [$assigned_to],
            'i'
        );

        if (!$assignee) {
            throw new Exception('Selected assignee not found');
        }
    }

    $resolved_at = in_array($status, ['resolved', 'closed'], true) ? date('Y-m-d H:i:s') : null;

    $updated = $db->execute(
        "UPDATE complaints
         SET status = ?, priority = ?, assigned_to = ?, resolution_notes = ?, resolved_at = ?
         WHERE complaint_id = ?",
        [$status, $priority, $assigned_to, $resolution_notes !== '' ? $resolution_notes : null, $resolved_at, $complaint_id],
        "ssissi"
    );

    if ($updated === false) {
        throw new Exception('Failed to update complaint');
    }

    SecurityHelper::logAudit(
        $db,
        $session->getUserId(),
        'UPDATE_COMPLAINT',
        'complaint',
        $complaint_id,
        $existing,
        [
            'status' => $status,
            'priority' => $priority,
            'assigned_to' => $assigned_to,
            'resolution_notes' => $resolution_notes,
            'resolved_at' => $resolved_at
        ]
    );

    header('Location: ' . buildPortalUrl('../pages/complaints.php', ['success' => 'Complaint updated successfully']));
    exit;
} catch (Exception $e) {
    $error = urlencode($e->getMessage());
    header('Location: ' . buildPortalUrl('../pages/complaints.php', ['error' => $e->getMessage()]));
    exit;
}
?>
