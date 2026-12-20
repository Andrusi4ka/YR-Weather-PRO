<?php
/**
 * Template: today, compact
 * $meta, $period, $timeseries, $days, $updated_at, $zone
 */

if (!defined('ABSPATH')) exit;

use YRWP\Forecast;
use YRWP\I18N;
use YRWP\Icons;
use YRWP\View;

wp_enqueue_style('yrwp-template-today-compact');

$rows = reset($days) ?: [];
$temperature = Forecast::summary($rows)['air_temperature'] ?? null;
if (!$temperature) {
    echo View::error($rows ? 'no_temperature_today' : 'no_data_today');
    return;
}
$icon = Icons::weather_svg(Forecast::symbol($rows));
?>

<div class="yrwp-body yrwp-template-today-compact">
    <div class="yrwp-today-compact">
        <?php if ($icon !== '') : ?>
            <div class="yrwp-today-compact__icon"><?php echo $icon; ?></div>
        <?php endif; ?>

        <div class="yrwp-today-compact__content">
            <div><span class="yrwp-today-compact__weekday"><?php echo esc_html(I18N::t('today')); ?></span></div>

            <div class="yrwp-today-compact__temps">
                <span class="yrwp-today-compact__temp yrwp-today-compact__temp--max"><?php echo esc_html((string) $temperature['max']); ?>&deg;</span>
            </div>

            <div class="yrwp-today-compact__range">
                <span class="yrwp-today-compact__range-value">
                <?php echo esc_html(I18N::format_value('air_temperature', $temperature['min'])); ?>
                /
                <?php echo esc_html(I18N::format_value('air_temperature', $temperature['max'])); ?>
                </span>
            </div>
        </div>
    </div>
</div>
