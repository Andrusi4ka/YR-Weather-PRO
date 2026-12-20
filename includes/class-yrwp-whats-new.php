<?php

namespace YRWP;

if (!defined('ABSPATH')) exit;

/**
 * "What's new" after an update, as in Relevant Slider: the changes since the
 * version a user last saw, from the Changelog of readme.txt, in a window on
 * the plugin's screens; on the Dashboard a notice that opens it. Once for each
 * user who may edit widgets, not after a first install.
 */
class Whats_New
{
    /** The version the site ran last. */
    const VERSION = 'yrwp_version';
    /** The version it was updated from, '' when that is not known. */
    const FROM = 'yrwp_updated_from';
    /** Per user: the version whose changes they have seen. */
    const SEEN = 'yrwp_seen_version';
    private const ACTION = 'yrwp_whats_new_seen';

    public static function init(): void
    {
        add_action('admin_init', [__CLASS__, 'track_version']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue'], 20);
        add_action('admin_notices', [__CLASS__, 'notice']);
        add_action('admin_footer', [__CLASS__, 'render']);
        add_action('wp_ajax_' . self::ACTION, [__CLASS__, 'seen']);
    }

    /**
     * Remembers a new version and the one before. A site without either has
     * just installed the plugin, or, when it has widgets, updated it from a
     * version before this option.
     */
    public static function track_version(): void
    {
        $stored = get_option(self::VERSION);
        if ($stored === YRWP_VERSION) {
            return;
        }
        if ($stored === false) {
            $stored = array_sum((array) wp_count_posts(CPT::POST_TYPE)) > 0 ? '' : YRWP_VERSION;
        }
        update_option(self::FROM, (string) $stored);
        update_option(self::VERSION, YRWP_VERSION);
    }

    /**
     * @param string $readme Text of readme.txt.
     * @return array version => its changes.
     */
    public static function changelog(string $readme): array
    {
        if (!preg_match('/^==\s*Changelog\s*==\s*$(.*?)(?=^==[^=]|\z)/ims', str_replace("\r\n", "\n", $readme), $section)) {
            return [];
        }
        $versions = [];
        foreach (preg_split('/^=\s*v?(\d[\d.]*)\s*=\s*$/m', $section[1], -1, PREG_SPLIT_DELIM_CAPTURE) as $i => $part) {
            if ($i % 2) {
                $version = $part;
            } elseif ($i && preg_match_all('/^\s*[*-]\s+(.+)$/m', $part, $items)) {
                $versions[$version] = array_map('trim', $items[1]);
            }
        }

        return $versions;
    }

    /**
     * The versions after $from up to $to; only $to when $from is ''.
     */
    public static function between(array $changelog, string $from, string $to): array
    {
        return array_filter($changelog, static function ($version) use ($from, $to): bool {
            return $from === ''
                ? (string) $version === $to
                : version_compare((string) $version, $from, '>') && version_compare((string) $version, $to, '<=');
        }, ARRAY_FILTER_USE_KEY);
    }

    /** What to show the current user: version => its changes. */
    private static function entries(): array
    {
        if (!current_user_can(Roles::EDIT)) {
            return [];
        }
        $seen = (string) get_user_meta(get_current_user_id(), self::SEEN, true);
        $from = $seen !== '' ? $seen : (string) get_option(self::FROM, YRWP_VERSION);
        if ($from !== '' && version_compare($from, YRWP_VERSION, '>=')) {
            return [];
        }

        return self::between(self::changelog((string) file_get_contents(YRWP_PATH . 'readme.txt')), $from, YRWP_VERSION);
    }

    /** @return string "plugin", where the window opens by itself, "dashboard" or ''. */
    private static function place(): string
    {
        $screen = get_current_screen();
        if (!$screen) {
            return '';
        }
        if (Admin::is_own_screen($screen)) {
            return 'plugin';
        }

        return $screen->id === 'dashboard' ? 'dashboard' : '';
    }

    public static function enqueue(): void
    {
        if (!self::place() || !self::entries()) {
            return;
        }
        wp_enqueue_style('yrwp-whats-new', YRWP_URL . 'assets/style/whats-new.css', [], yrwp_asset_version('assets/style/whats-new.css'));
        wp_enqueue_script('yrwp-whats-new', YRWP_URL . 'assets/whats-new.js', ['jquery'], yrwp_asset_version('assets/whats-new.js'), true);
        wp_localize_script('yrwp-whats-new', 'YRWP_NEWS', [
            'ajax' => admin_url('admin-ajax.php'),
            'action' => self::ACTION,
            'nonce' => wp_create_nonce(self::ACTION),
            'opens' => self::place() === 'plugin',
        ]);
    }

    public static function notice(): void
    {
        if (self::place() === 'dashboard' && self::entries()) {
            printf(
                '<div class="notice notice-info is-dismissible yrwp-news-notice"><p>%s <button type="button" class="button-link yrwp-news-open">%s</button></p></div>',
                esc_html(I18N::t('news_updated', ['version' => YRWP_VERSION])),
                esc_html(I18N::t('news_see'))
            );
        }
    }

    public static function render(): void
    {
        $entries = self::place() ? self::entries() : [];
        if (!$entries) {
            return;
        }
        ?>
        <div class="yrwp-news" role="dialog" aria-modal="true" aria-labelledby="yrwp-news-title" hidden>
            <div class="yrwp-news__backdrop"></div>
            <div class="yrwp-news__box">
                <div class="yrwp-news__head">
                    <h2 id="yrwp-news-title"><?php echo esc_html(I18N::t('news_title', ['version' => YRWP_VERSION])); ?></h2>
                    <button type="button" class="yrwp-news__close" aria-label="<?php echo esc_attr(I18N::t('close')); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
                </div>
                <div class="yrwp-news__body">
                    <?php foreach ($entries as $version => $changes) : ?>
                        <?php echo count($entries) > 1 ? '<h3>' . esc_html((string) $version) . '</h3>' : ''; ?>
                        <ul>
                            <?php foreach ($changes as $change) : ?>
                                <li><?php echo esc_html($change); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endforeach; ?>
                </div>
                <div class="yrwp-news__foot">
                    <a href="<?php echo esc_url(YRWP_REPOSITORY . 'releases'); ?>" target="_blank" rel="noopener"><?php echo esc_html(I18N::t('news_all')); ?></a>
                    <button type="button" class="button button-primary yrwp-news__done"><?php echo esc_html(I18N::t('news_done')); ?></button>
                </div>
            </div>
        </div>
        <?php
    }

    /** Not again for this user until the next version. */
    public static function seen(): void
    {
        check_ajax_referer(self::ACTION, 'nonce');
        update_user_meta(get_current_user_id(), self::SEEN, YRWP_VERSION);
        wp_send_json_success();
    }
}
