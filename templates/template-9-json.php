<?php
/**
 * Template: the data as JSON (9 days)
 * $meta, $period, $timeseries, $days, $updated_at, $zone
 */

if (!defined('ABSPATH')) exit;

\YRWP\View::json('9', $meta, $timeseries, $days);
