<?php
// Prevent direct access
if (!defined('INCLUDED')) {
    die('Direct access not allowed');
}

/**
 * Sort classes: S1A–S6Z, then L3A–L6Z, with suffixes sorted alphabetically
 * @param string $a First class (e.g., 'S1A', 'L4SOD')
 * @param string $b Second class
 * @return int Comparison result
 */
function sortClasses($a, $b) {
    // Extract prefix (S or L)
    $prefix_a = substr($a, 0, 1);
    $prefix_b = substr($b, 0, 1);
    
    // Extract number (1–6)
    preg_match('/[1-6]/', $a, $num_a_matches);
    preg_match('/[1-6]/', $b, $num_b_matches);
    $num_a = (int) $num_a_matches[0];
    $num_b = (int) $num_b_matches[0];
    
    // Extract suffix (e.g., A, B, SOD, BUC)
    $suffix_a = substr($a, 2);
    $suffix_b = substr($b, 2);
    
    // Compare prefix first (S before L)
    if ($prefix_a !== $prefix_b) {
        return $prefix_a === 'S' ? -1 : 1;
    }
    
    // If prefixes are the same, compare numbers
    if ($num_a !== $num_b) {
        return $num_a <=> $num_b;
    }
    
    // If numbers are the same, compare suffixes alphabetically
    return strcmp($suffix_a, $suffix_b);
}
?>