<?php
/**
 * Template: the data as JSON (today)
 * $meta, $period, $timeseries, $days, $updated_at, $zone
 */

if (!defined('ABSPATH')) exit;

\YRWP\View::json('today', $meta, $timeseries, $days);
