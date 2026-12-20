<?php

namespace YRWP;

if (!defined('ABSPATH')) exit;

final class Plugin
{
    private const CLASSES = [
        'i18n', 'roles', 'location', 'met', 'forecast', 'token-set', 'own-html', 'svg', 'icons', 'view', 'settings',
        'shortcode', 'rest', 'cpt', 'tokens', 'editor', 'preview', 'info', 'admin', 'whats-new',
    ];

    private static $instance = null;

    public static function instance(): self
    {
        if (self::$instance === null) self::$instance = new self();
        return self::$instance;
    }

    private function __construct()
    {
        foreach (self::CLASSES as $name) {
            require_once YRWP_PATH . 'includes/class-yrwp-' . $name . '.php';
        }

        Roles::init();
        CPT::init();
        Admin::init();
        Icons::init();
        Preview::init();
        Shortcode::init();
        Rest::init();
        Whats_New::init();
    }
}
