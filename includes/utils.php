<?php
/**
 * Shared utility functions for the CRM application
 */

/**
 * Convert timestamp to human-readable "time ago" format
 * 
 * @param string $timestamp Database timestamp
 * @return string Formatted time ago string in Russian
 */
function getTimeAgo(string $timestamp): string {
    $time = strtotime($timestamp);
    
    // Handle invalid timestamps
    if ($time === false) {
        return $timestamp;
    }
    
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'только что';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . ' мин назад';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' ч назад';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' д назад';
    } else {
        return date('d.m.Y H:i', $time);
    }
}

/**
 * Escape HTML to prevent XSS
 * 
 * @param string $text Input text
 * @return string Escaped text
 */
function escapeHtml(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Format currency amount in Russian rubles
 * 
 * @param float $amount Amount to format
 * @return string Formatted currency string
 */
function formatCurrency(float $amount): string {
    return number_format($amount, 2, ',', ' ') . ' ₽';
}

/**
 * Format phone number to Russian format
 * 
 * @param string $phone Phone number
 * @return string Formatted phone number
 */
function formatPhone(string $phone): string {
    $clean = preg_replace('/[^0-9]/', '', $phone);
    
    if (strlen($clean) === 11 && $clean[0] === '7') {
        return '+7 (' . substr($clean, 1, 3) . ') ' . 
               substr($clean, 4, 3) . '-' . 
               substr($clean, 7, 2) . '-' . 
               substr($clean, 9, 2);
    }
    
    return $phone;
}
