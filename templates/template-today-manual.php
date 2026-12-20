<?php
/**
 * Template: today, the widget's own HTML
 * $meta, $period, $timeseries, $days, $updated_at, $zone
 */

if (!defined('ABSPATH')) exit;

echo \YRWP\Own_HTML::render(
    \YRWP\Own_HTML::template('today', $meta),
    \YRWP\Own_HTML::tokens('today', $meta, reset($days) ?: [], $updated_at)
);
