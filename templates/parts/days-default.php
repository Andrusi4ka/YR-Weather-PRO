<?php
/**
 * 7 and 9 days, default: all of them in short, then a card for each.
 * $limit, $days, $updated_at, $zone
 */

if (!defined('ABSPATH')) exit;

use YRWP\Forecast;
use YRWP\I18N;
use YRWP\View;

$days = array_slice($days, 0, $limit, true);
$cards = array_filter(array_map([Forecast::class, 'card'], array_map('strval', array_keys($days)), $days));
if (!$cards) {
    echo View::error('no_forecast_data');
    return;
}
$range = I18N::format_date_range(Forecast::day(array_key_first($days)), Forecast::day(array_key_last($days)));
$block = 'yrwp-forecast-default';
?>

<div class="yrwp-body yrwp-template-<?php echo (int) $limit; ?>-default">
    <div class="yrwp-forecast-default">
        <section class="yrwp-forecast-default__hero">
            <div class="yrwp-forecast-default__hero-copy">
                <p class="yrwp-forecast-default__eyebrow"><?php echo esc_html(I18N::t('days_' . $limit)); ?></p>
                <h3 class="yrwp-forecast-default__title"><?php echo esc_html($range); ?></h3>
                <?php View::updated($block, $updated_at, $zone); ?>
            </div>
            <?php View::overview($block, Forecast::overview(array_column($cards, 'summary'))); ?>
        </section>

        <section class="yrwp-forecast-default__timeline yrwp-forecast-default__timeline--<?php echo (int) $limit; ?>">
            <?php foreach ($cards as $card) : ?>
                <article class="yrwp-forecast-default__card">
                    <div class="yrwp-forecast-default__card-top">
                        <div>
                            <p class="yrwp-forecast-default__day"><?php echo esc_html($card['weekday']); ?></p>
                            <?php if ($card['text'] !== '') : ?>
                                <p class="yrwp-forecast-default__weather-text"><?php echo esc_html($card['text']); ?></p>
                            <?php endif; ?>
                        </div>
                        <time class="yrwp-forecast-default__date"><?php echo esc_html($card['date']); ?></time>
                    </div>

                    <div class="yrwp-forecast-default__hero-row">
                        <?php if ($card['icon'] !== '') : ?>
                            <div class="yrwp-forecast-default__icon"><?php echo $card['icon']; ?></div>
                        <?php endif; ?>
                        <div class="yrwp-forecast-default__temperature">
                            <?php echo esc_html($card['summary']['air_temperature']['min']); ?>&deg;<br><?php echo esc_html($card['summary']['air_temperature']['max']); ?>&deg;
                        </div>
                    </div>

                    <div class="yrwp-forecast-default__details">
                        <?php
                        foreach (array_diff_key($card['summary'], ['air_temperature' => 1]) as $key => $value) {
                            View::detail($block, $key, $value);
                        }
                        ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    </div>
</div>
