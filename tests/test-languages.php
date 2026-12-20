<?php
/**
 * The three languages have the same texts, and the plugin asks for no other.
 */

use YRWP\I18N;

class Test_YRWP_Languages extends YRWP_TestCase
{
    private function read(string $file): array
    {
        return include YRWP_PATH . 'includes/languages/' . $file . '.php';
    }

    private function keys(array $texts): array
    {
        $keys = [];
        foreach ($texts as $key => $value) {
            $keys[$key] = is_array($value) ? $this->keys($value) : 1;
        }
        ksort($keys);

        return $keys;
    }

    public function test_the_same_texts()
    {
        foreach (['', 'info-', 'tokens-'] as $kind) {
            $english = $this->keys($this->read($kind . 'en'));
            $this->assertNotEmpty($english);
            foreach (['nb', 'uk'] as $language) {
                $this->assertSame($english, $this->keys($this->read($kind . $language)), $kind . $language);
            }
        }
    }

    public function test_every_text_asked_for_is_there()
    {
        $texts = $this->read('en')['texts'];
        $files = array_merge(glob(YRWP_PATH . 'includes/*.php'), glob(YRWP_PATH . 'templates/*.php'), glob(YRWP_PATH . 'templates/parts/*.php'));
        foreach ($files as $file) {
            preg_match_all("/I18N::t\('(\w+)'[,)]/", file_get_contents($file), $used);
            $this->assertSame([], array_values(array_diff($used[1], array_keys($texts))), basename($file));
        }
    }

    public function test_dates_in_the_places_zone()
    {
        $time = strtotime('2026-07-10T22:30:00Z'); // Past midnight in Oslo.
        $this->assertSame(
            I18N::weekday_name($time + DAY_IN_SECONDS, new DateTimeZone('UTC')),
            I18N::weekday_name($time, new DateTimeZone('Europe/Oslo'))
        );
    }
}
