<?php
/**
 * Template: 9 days, compact
 * $meta, $period, $timeseries, $days, $updated_at, $zone
 */

if (!defined('ABSPATH')) exit;

wp_enqueue_style('yrwp-template-9-compact');

$limit = 9;
require YRWP_PATH . 'templates/parts/days-compact.php';
