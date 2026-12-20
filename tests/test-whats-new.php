<?php
/**
 * The window with the changes after an update.
 */

use YRWP\Whats_New;

class Test_YRWP_Whats_New extends YRWP_TestCase
{
    const README = "=== X ===\n\n== Changelog ==\n\n= 2.0.0 =\n* Two.\n* More.\n\n= 1.1.0 =\n* One one.\n\n= 1.0.0 =\n* First.\n\n== Upgrade Notice ==\n\n= 2.0.0 =\n* Not this.\n";

    public function test_the_changelog_is_read()
    {
        $this->assertSame(['2.0.0' => ['Two.', 'More.'], '1.1.0' => ['One one.'], '1.0.0' => ['First.']], Whats_New::changelog(self::README));
        $this->assertSame([], Whats_New::changelog('no changelog'));
    }

    public function test_the_versions_since()
    {
        $log = Whats_New::changelog(self::README);
        $this->assertSame(['2.0.0', '1.1.0'], array_keys(Whats_New::between($log, '1.0.0', '2.0.0')));
        $this->assertSame(['2.0.0'], array_keys(Whats_New::between($log, '', '2.0.0')));
        $this->assertSame([], Whats_New::between($log, '2.0.0', '2.0.0'));
    }

    public function test_this_version_has_changes_to_show()
    {
        $this->assertNotEmpty(Whats_New::changelog(file_get_contents(YRWP_PATH . 'readme.txt'))[YRWP_VERSION] ?? []);
    }

    private function window(): string
    {
        ob_start();
        Whats_New::render();

        return (string) ob_get_clean();
    }

    public function test_shown_after_an_update_to_those_who_edit()
    {
        $this->option(Whats_New::VERSION, YRWP_VERSION);
        $this->option(Whats_New::FROM, '0.0.1');
        set_current_screen('dashboard');
        $this->as_role('administrator');
        $this->assertStringContainsString('yrwp-news__box', $this->window());

        $this->allow([]);
        $this->as_role('editor');
        $this->assertSame('', $this->window());

        // Just installed: nothing is new.
        $this->as_role('administrator');
        $this->option(Whats_New::FROM, YRWP_VERSION);
        $this->assertSame('', $this->window());
    }
}
