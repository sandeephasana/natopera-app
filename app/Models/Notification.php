<?php

namespace App\Models;

use App\Models\Database;

/** @deprecated Legacy Administrative Management Tool. Not used in NATOPERA. Do not reference in new code. */
class Notification {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function createNotification($employeeId, $type, $message, $redirectUrl, $recipientType = 'employee') {
        $sql = "INSERT INTO `epms_notifications` (`employee_id`, `recipient_type`, `type`, `message`, `redirect_url`, `is_read`, `created_at`) 
                VALUES (?, ?, ?, ?, ?, 0, NOW())";
        $this->db->query($sql, [$employeeId, $recipientType, $type, $message, $redirectUrl]);
    }

    public function getUnreadCount($employeeId, $recipientType = 'employee') {
        $sql = "SELECT COUNT(*) as count FROM `epms_notifications` 
                WHERE `employee_id` = ? AND `recipient_type` = ? AND `is_read` = 0";
        $result = $this->db->fetch($sql, [$employeeId, $recipientType]);
        return $result['count'] ?? 0;
    }

    public function getNotifications($employeeId, $recipientType = 'employee', $limit = 10) {
        $limit = (int)$limit;
        $sql = "SELECT * FROM `epms_notifications` 
                WHERE `employee_id` = ? AND `recipient_type` = ? 
                ORDER BY `created_at` DESC LIMIT $limit";
        return $this->db->fetchAll($sql, [$employeeId, $recipientType]);
    }

    public function getAllNotifications($employeeId, $recipientType = 'employee', $limit = 20, $offset = 0) {
        $limit = (int)$limit;
        $offset = (int)$offset;
        $sql = "SELECT * FROM `epms_notifications` 
                WHERE `employee_id` = ? AND `recipient_type` = ? 
                ORDER BY `created_at` DESC LIMIT $limit OFFSET $offset";
        return $this->db->fetchAll($sql, [$employeeId, $recipientType]);
    }

    public function getTotalCount($employeeId, $recipientType = 'employee') {
        $sql = "SELECT COUNT(*) as count FROM `epms_notifications` 
                WHERE `employee_id` = ? AND `recipient_type` = ?";
        $result = $this->db->fetch($sql, [$employeeId, $recipientType]);
        return $result['count'] ?? 0;
    }

    public function markAsRead($id, $employeeId, $recipientType = 'employee') {
        $sql = "UPDATE `epms_notifications` SET `is_read` = 1 WHERE `id` = ? AND `employee_id` = ? AND `recipient_type` = ?";
        $this->db->query($sql, [$id, $employeeId, $recipientType]);
    }
    
    public function markAllAsRead($employeeId, $recipientType = 'employee') {
        $sql = "UPDATE `epms_notifications` SET `is_read` = 1 WHERE `employee_id` = ? AND `recipient_type` = ?";
        $this->db->query($sql, [$employeeId, $recipientType]);
    }

    public function deleteNotification($id, $employeeId, $recipientType = 'employee') {
        $sql = "DELETE FROM `epms_notifications` WHERE `id` = ? AND `employee_id` = ? AND `recipient_type` = ?";
        $this->db->query($sql, [$id, $employeeId, $recipientType]);
    }
}
