<?php
/**
 * 7 and 9 days, compact: a card for each.
 * $limit, $days
 */

if (!defined('ABSPATH')) exit;

use YRWP\Forecast;
use YRWP\View;

$days = array_slice($days, 0, $limit, true);
$cards = array_filter(array_map([Forecast::class, 'card'], array_map('strval', array_keys($days)), $days));
if (!$cards) {
    echo View::error('no_forecast_data');
    return;
}
?>

<div class="yrwp-body yrwp-template-<?php echo (int) $limit; ?>-compact">
    <section class="yrwp-forecast-compact__timeline yrwp-forecast-compact__timeline--<?php echo (int) $limit; ?>">
        <?php foreach ($cards as $card) : ?>
            <article class="yrwp-forecast-compact__card">
                <div class="yrwp-forecast-compact__card-top">
                    <div>
                        <p class="yrwp-forecast-compact__day"><?php echo esc_html($card['weekday']); ?></p>
                        <?php if ($card['text'] !== '') : ?>
                            <p class="yrwp-forecast-compact__weather-text"><?php echo esc_html($card['text']); ?></p>
                        <?php endif; ?>
                    </div>
                    <time class="yrwp-forecast-compact__date"><?php echo esc_html($card['date']); ?></time>
                </div>

                <div class="yrwp-forecast-compact__hero-row">
                    <?php if ($card['icon'] !== '') : ?>
                        <div class="yrwp-forecast-compact__icon"><?php echo $card['icon']; ?></div>
                    <?php endif; ?>
                    <div class="yrwp-forecast-compact__temperature">
                        <?php echo esc_html($card['summary']['air_temperature']['min']); ?>&deg;<?php echo $limit === 9 ? ' / ' : '<br>'; ?><?php echo esc_html($card['summary']['air_temperature']['max']); ?>&deg;
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
</div>
