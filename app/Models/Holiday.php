<?php

namespace App\Models;

use App\Models\Database;
use PDOException;

/** @deprecated Legacy Administrative Management Tool. Not used in NATOPERA. Do not reference in new code. */
class Holiday {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function getHolidays($month = null, $year = null) {
        $sql = "SELECT * FROM `epms_public_holidays` WHERE 1=1";
        $params = [];
        
        if ($month && $year) {
            $sql .= " AND MONTH(`holiday_date`) = ? AND YEAR(`holiday_date`) = ?";
            $params[] = $month;
            $params[] = $year;
        } elseif ($year) {
            $sql .= " AND YEAR(`holiday_date`) = ?";
            $params[] = $year;
        }
        
        $sql .= " ORDER BY `holiday_date` ASC";
        return $this->db->fetchAll($sql, $params);
    }
    
    public function add($date, $title, $description = '') {
        $sql = "INSERT INTO `epms_public_holidays` (`holiday_date`, `title`, `description`) VALUES (?, ?, ?)";
        try {
            $this->db->query($sql, [$date, $title, $description]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public function getUpcomingHolidays($limit = 5) {
        $today = date('Y-m-d');
        $limit = (int)$limit;
        $sql = "SELECT * FROM `epms_public_holidays` WHERE `holiday_date` >= ? ORDER BY `holiday_date` ASC LIMIT $limit";
        return $this->db->fetchAll($sql, [$today]);
    }

    public function delete($id) {
        $sql = "DELETE FROM `epms_public_holidays` WHERE `id` = ?";
        try {
            $this->db->query($sql, [$id]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
}
