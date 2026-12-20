<?php
/**
 * Template: today, default
 * $meta, $period, $timeseries, $days, $updated_at, $zone
 */

if (!defined('ABSPATH')) exit;

use YRWP\Forecast;
use YRWP\I18N;
use YRWP\Icons;
use YRWP\Shortcode;
use YRWP\View;

wp_enqueue_style('yrwp-template-today-default');

$today = (string) array_key_first($days);
$rows = $days[$today] ?? [];
if (!$rows) {
    echo View::error('no_data_today');
    return;
}
$block = 'yrwp-today-default';
?>

<div class="yrwp-body yrwp-template-today-default">
    <div class="yrwp-today-default">
        <section class="yrwp-today-default__hero">
            <div class="yrwp-today-default__hero-copy">
                <p class="yrwp-today-default__eyebrow"><?php echo esc_html(I18N::weekday_name(Forecast::day($today))); ?></p>
                <h3 class="yrwp-today-default__title"><?php echo esc_html(I18N::format_date(Forecast::day($today))); ?></h3>
                <?php View::updated($block, $updated_at, $zone); ?>
            </div>
            <?php View::overview($block, Forecast::summary($rows)); ?>
        </section>

        <section class="yrwp-today-default__timeline">
            <?php foreach ($rows as $row) :
                $symbol = Forecast::symbol([$row]);
                $text = I18N::symbol_description($symbol);
                $icon = Icons::weather_svg($symbol);
                $temperature = Forecast::value($row, 'air_temperature');
                $fields = array_keys($row['data']['instant']['details'] ?? []);
            ?>
                <article class="yrwp-today-default__card">
                    <div class="yrwp-today-default__card-top">
                        <time class="yrwp-today-default__time"><?php echo esc_html((string) wp_date(Shortcode::get_site_time_format(), Forecast::timestamp($row), $zone)); ?></time>
                        <?php if ($text !== '') : ?>
                            <p class="yrwp-today-default__weather-text"><?php echo esc_html($text); ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="yrwp-today-default__hero-row">
                        <?php if ($icon !== '') : ?>
                            <div class="yrwp-today-default__icon"><?php echo $icon; ?></div>
                        <?php endif; ?>

                        <?php if ($temperature !== null) : ?>
                            <div class="yrwp-today-default__temperature">
                                <?php echo esc_html(I18N::format_value('air_temperature', $temperature)); ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="yrwp-today-default__details">
                        <?php
                        foreach (array_unique(array_merge($fields, ['precipitation_amount'])) as $key) {
                            View::detail($block, $key, Forecast::value($row, $key));
                        }
                        ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    </div>
</div>
