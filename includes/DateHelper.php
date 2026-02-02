<?php

/**
 * Date Helper Utilities
 * Shared date handling functions for APIs
 */
class DateHelper {
    /**
     * Convert empty or invalid date strings to NULL
     * Validates date format before returning
     * 
     * @param mixed $date The date value to process
     * @return string|null Valid date string or NULL
     */
    public static function nullifyEmptyDate($date) {
        // Return NULL for empty values
        if (empty($date)) {
            return null;
        }
        
        // Convert to string
        $dateStr = (string)$date;
        
        // Check for invalid date markers
        if (in_array($dateStr, ['0000-00-00', '0000-00-00 00:00:00', ''], true)) {
            return null;
        }
        
        // Validate date format (basic check)
        // Accepts: YYYY-MM-DD or YYYY-MM-DD HH:MM:SS
        if (!preg_match('/^\d{4}-\d{2}-\d{2}/', $dateStr)) {
            return null;
        }
        
        // Additional validation: check if it's a valid date
        $timestamp = strtotime($dateStr);
        if ($timestamp === false) {
            return null;
        }
        
        return $dateStr;
    }
    
    /**
     * Format a date for database storage
     * 
     * @param mixed $date The date value to format
     * @param string $format The output format (default: Y-m-d)
     * @return string|null Formatted date or NULL
     */
    public static function formatForDb($date, $format = 'Y-m-d') {
        $cleaned = self::nullifyEmptyDate($date);
        if ($cleaned === null) {
            return null;
        }
        
        $timestamp = strtotime($cleaned);
        if ($timestamp === false) {
            return null;
        }
        
        return date($format, $timestamp);
    }
}
