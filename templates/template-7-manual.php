<?php
/**
 * Template: 7 days, the widget's own HTML
 * $meta, $period, $timeseries, $days, $updated_at, $zone
 */

if (!defined('ABSPATH')) exit;

echo \YRWP\Own_HTML::render(
    \YRWP\Own_HTML::template('7', $meta),
    \YRWP\Own_HTML::tokens('7', $meta, array_slice($days, 0, 7, true), $updated_at)
);
