<?php
/**
 * Template: 9 days, the widget's own HTML
 * $meta, $period, $timeseries, $days, $updated_at, $zone
 */

if (!defined('ABSPATH')) exit;

echo \YRWP\Own_HTML::render(
    \YRWP\Own_HTML::template('9', $meta),
    \YRWP\Own_HTML::tokens('9', $meta, array_slice($days, 0, 9, true), $updated_at)
);
