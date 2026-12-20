<?php
/**
 * Template: the data as JSON (7 days)
 * $meta, $period, $timeseries, $days, $updated_at, $zone
 */

if (!defined('ABSPATH')) exit;

\YRWP\View::json('7', $meta, $timeseries, $days);
