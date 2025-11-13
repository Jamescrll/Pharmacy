<?php
// Store Hours Configuration for Pharmacy System
// This file defines when customers can place orders

class StoreHours {
    // Store operating hours (24-hour format)
    const STORE_OPEN_TIME = '06:00';    // 6:00 AM
    const STORE_CLOSE_TIME = '19:30';   // 7:30 PM
    
    // Initialize timezone
    private static function initTimezone() {
        date_default_timezone_set('Asia/Manila');
    }
    
    public static function isStoreOpen($current_time = null) {
        self::initTimezone();
        if ($current_time === null) {
            $current_time = date('H:i');
        }
        
        // Convert times to minutes for easier comparison
        $current_minutes = self::timeToMinutes($current_time);
        $open_minutes = self::timeToMinutes(self::STORE_OPEN_TIME);
        $close_minutes = self::timeToMinutes(self::STORE_CLOSE_TIME);
        
        return ($current_minutes >= $open_minutes && $current_minutes <= $close_minutes);
    }
    
    public static function getStoreStatus() {
        self::initTimezone();
        $is_open = self::isStoreOpen();
        $current_time = date('H:i');
        
        if ($is_open) {
            return [
                'status' => 'open',
                'message' => 'Store is currently open for orders',
                'next_change' => 'Closes at ' . self::formatTime(self::STORE_CLOSE_TIME),
                'can_order' => true
            ];
        } else {
            return [
                'status' => 'closed',
                'message' => 'Store is currently closed',
                'next_change' => 'Opens at ' . self::formatTime(self::STORE_OPEN_TIME),
                'can_order' => false
            ];
        }
    }
    
    public static function getClosureMessage() {
        return "🕰️ Store Hours: " . self::formatTime(self::STORE_OPEN_TIME) . " - " . self::formatTime(self::STORE_CLOSE_TIME) . 
               "<br>We're currently closed. Please place your order during store hours.";
    }
    
    private static function timeToMinutes($time) {
        list($hours, $minutes) = explode(':', $time);
        return ($hours * 60) + $minutes;
    }
    
    private static function formatTime($time) {
        $timestamp = strtotime($time);
        return date('g:i A', $timestamp);
    }
    
    public static function getTimeUntilOpen() {
        self::initTimezone();
        if (self::isStoreOpen()) {
            return null;
        }
        
        $now = new DateTime();
        $tomorrow = clone $now;
        $tomorrow->modify('+1 day');
        
        // If it's past closing time today, calculate time until tomorrow's opening
        if (date('H:i') > self::STORE_CLOSE_TIME) {
            $open_time = DateTime::createFromFormat('H:i', self::STORE_OPEN_TIME);
            $open_time->setDate($tomorrow->format('Y'), $tomorrow->format('m'), $tomorrow->format('d'));
        } else {
            // If it's before opening time today
            $open_time = DateTime::createFromFormat('H:i', self::STORE_OPEN_TIME);
            $open_time->setDate($now->format('Y'), $now->format('m'), $now->format('d'));
        }
        
        $diff = $now->diff($open_time);
        
        if ($diff->d > 0) {
            return $diff->format('%h hours and %i minutes');
        } else {
            return $diff->format('%h hours and %i minutes');
        }
    }
}
?>