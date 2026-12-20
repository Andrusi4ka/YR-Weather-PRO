<?php
/**
 * Template: the data as JSON (current)
 * $meta, $period, $timeseries, $days, $updated_at, $zone
 */

if (!defined('ABSPATH')) exit;

\YRWP\View::json('current', $meta, $timeseries, $days);
