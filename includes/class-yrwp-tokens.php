<?php

namespace YRWP;

if (!defined('ABSPATH')) exit;

/**
 * What the tokens of one's own HTML mean (languages/tokens-*.php), beside its editor.
 */
class Tokens
{
    /**
     * @param string $template Key in manual_templates: a period, or a period with "_item".
     * @return array token => explanation with an example, in the language of the admin.
     */
    public static function help(string $template): array
    {
        return array_map([__CLASS__, 'with_example'], self::texts($template));
    }

    /**
     * "Wind. (Example: 5 m/s)" => "Wind: 5 m/s". Examples that only say
     * "an icon" are left out.
     */
    private static function with_example(string $text): string
    {
        if (!preg_match('/^(.*?)\.?\s*\(Example: (.*)\)$/s', $text, $match)) {
            return $text;
        }

        return preg_match('/icon/', $match[2]) ? $match[1] . '.' : $match[1] . ': ' . $match[2];
    }

    private static function texts(string $template): array
    {
        if ($template === 'today_item') {
            return array_diff_key(I18N::tokens('current'), ['title' => 1, 'short_text' => 1, 'long_text' => 1]);
        }
        $names = ['7' => 'days', '9' => 'days', '7_item' => 'day_item', '9_item' => 'day_item'];

        return I18N::tokens($names[$template] ?? $template);
    }
}
