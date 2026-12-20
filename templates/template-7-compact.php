<?php
/**
 * Template: 7 days, compact
 * $meta, $period, $timeseries, $days, $updated_at, $zone
 */

if (!defined('ABSPATH')) exit;

wp_enqueue_style('yrwp-template-7-compact');

$limit = 7;
require YRWP_PATH . 'templates/parts/days-compact.php';
