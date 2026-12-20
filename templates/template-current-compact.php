<?php
/**
 * Template: current weather, compact
 * $meta, $period, $timeseries, $days, $updated_at, $zone
 */

if (!defined('ABSPATH')) exit;

use YRWP\Forecast;
use YRWP\I18N;
use YRWP\Icons;

wp_enqueue_style('yrwp-template-current-compact');

$row = $timeseries[0];
$icon = Icons::weather_svg(Forecast::symbol([$row]));
$temperature = Forecast::value($row, 'air_temperature');
?>

<div class="yrwp-body yrwp-template-current-compact yrwp-template-current-full">
    <div class="yrwp-current-full" data-yrwp-period="current">
        <div class="main-compact">
            <section class="yrwp-current-full__symbols">
                <div class="yrwp-symbol" data-field="symbol_code" data-range="next_1_hours">
                    <?php if ($icon !== '') : ?>
                        <div class="yrwp-icon" style="width:150px;height:150px;"><?php echo $icon; ?></div>
                    <?php endif; ?>
                </div>
            </section>

            <div class="main-left-info">
                <div class="yrwp-custom-text-short"><span><?php echo esc_html(I18N::t('today')); ?></span></div>
                <section class="yrwp-current-full__instant">
                    <dl class="yrwp-fields yrwp-fields--instant">
                        <?php if ($temperature !== null) : ?>
                            <div class="yrwp-field yrwp-field-air_temperature" data-field="air_temperature"><dd class="yrwp-field__value"><?php echo esc_html((string) $temperature); ?>&deg;</dd></div>
                        <?php endif; ?>
                    </dl>
                </section>
            </div>
        </div>
    </div>
</div>
