<?php
/**
 * Template: 9 days, default
 * $meta, $period, $timeseries, $days, $updated_at, $zone
 */

if (!defined('ABSPATH')) exit;

wp_enqueue_style('yrwp-template-9-default');

$limit = 9;
require YRWP_PATH . 'templates/parts/days-default.php';
