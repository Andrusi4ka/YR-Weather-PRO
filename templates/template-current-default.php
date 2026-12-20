<?php
/**
 * Template: current weather, default
 * $meta, $period, $timeseries, $days, $updated_at, $zone
 */

if (!defined('ABSPATH')) exit;

use YRWP\Forecast;
use YRWP\I18N;
use YRWP\Icons;

wp_enqueue_style('yrwp-template-current-default');

$row = $timeseries[0];
$icon = Icons::weather_svg(Forecast::symbol([$row]));
$temperature = Forecast::value($row, 'air_temperature');
?>

<div class="yrwp-body yrwp-template-current-default yrwp-template-current-full">
    <div class="yrwp-current-full" data-yrwp-period="current">
        <section class="yrwp-current-full__symbols">
            <div class="yrwp-symbol" data-field="symbol_code" data-range="next_1_hours">
                <?php if ($icon !== '') : ?>
                    <div class="yrwp-icon" style="width:150px;height:150px;"><?php echo $icon; ?></div>
                <?php endif; ?>
            </div>

            <?php if ($temperature !== null) : ?>
                <div class="yrwp-current-full__temperature" data-field="air_temperature">
                    <span class="yrwp-current-full__temperature-value"><?php echo esc_html(I18N::format_value('air_temperature', $temperature)); ?></span>
                </div>
            <?php endif; ?>
        </section>

        <section class="yrwp-current-full__instant">
            <dl class="yrwp-fields yrwp-fields--instant">
                <?php
                foreach (array_keys(Forecast::FIELDS) as $key) :
                    $value = Forecast::value($row, $key);
                    if ($key === 'air_temperature' || $value === null) {
                        continue;
                    }
                    $label = I18N::field_label($key);
                    $icon = Icons::detail_img($key, 'yrwp-field__icon');
                ?>
                    <div class="yrwp-field yrwp-field-<?php echo esc_attr($key); ?>" data-field="<?php echo esc_attr($key); ?>">
                        <?php if ($icon !== '') : ?>
                            <dt class="yrwp-field__label yrwp-field__label--icon" title="<?php echo esc_attr($label); ?>" aria-label="<?php echo esc_attr($label); ?>"><?php echo $icon; ?></dt>
                        <?php else : ?>
                            <dt class="yrwp-field__label"><?php echo esc_html($label); ?></dt>
                        <?php endif; ?>
                        <dd class="yrwp-field__value"><?php echo esc_html(I18N::format_value($key, $value)); ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </section>
    </div>
</div>
