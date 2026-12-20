<?php
/**
 * Template: current weather, the widget's own HTML
 * $meta, $period, $timeseries, $days, $updated_at, $zone
 */

if (!defined('ABSPATH')) exit;

echo \YRWP\Own_HTML::render(
    \YRWP\Own_HTML::template('current', $meta),
    \YRWP\Own_HTML::tokens('current', $meta, $timeseries[0], $updated_at)
);
