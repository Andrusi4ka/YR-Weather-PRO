<?php
/**
 * YR Weather → Settings → Roles: what each role may do with the widgets.
 */

use YRWP\Roles;

class Test_YRWP_Roles extends YRWP_TestCase
{
    private function may(): array
    {
        return array_keys(array_filter(array_map('current_user_can', Roles::ACTIONS)));
    }

    public function test_administrators_always_the_others_when_given()
    {
        $this->allow([]);
        $this->as_role('administrator');
        $this->assertSame(['edit', 'create', 'delete'], $this->may());
        $this->as_role('editor');
        $this->assertSame([], $this->may());

        $this->allow(['editor' => ['edit' => 1], 'author' => ['edit' => 1, 'delete' => 1]]);
        $this->as_role('editor');
        $this->assertSame(['edit'], $this->may());
        $this->as_role('author');
        $this->assertSame(['edit', 'delete'], $this->may());
        $this->as_role('contributor');
        $this->assertSame([], $this->may());
    }

    public function test_the_roles_themselves_are_not_changed()
    {
        $this->allow(['editor' => ['edit' => 1]]);
        $this->assertFalse(get_role('editor')->has_cap(Roles::EDIT));
    }

    public function test_what_is_kept()
    {
        $this->assertSame(['editor' => ['edit' => true, 'create' => true]], Roles::sanitize([
            'editor' => ['edit' => '1', 'create' => '1', 'hack' => '1'],
            'author' => ['create' => '1', 'delete' => '1'],
            'administrator' => ['edit' => '1'],
            'no-such-role' => ['edit' => '1'],
            'subscriber' => 'edit',
        ]));
        $this->assertSame([], Roles::sanitize('editor'));
    }

    public function test_one_widget()
    {
        $id = $this->widget($this->settings());
        $cap = get_post_type_object('yrwp_widget')->cap;
        $this->allow(['editor' => ['edit' => 1]]);
        $this->as_role('editor');
        $this->assertTrue(current_user_can('edit_post', $id));
        $this->assertFalse(current_user_can('delete_post', $id));
        $this->assertFalse(current_user_can($cap->create_posts));

        $this->allow(['editor' => ['edit' => 1, 'create' => 1, 'delete' => 1]]);
        $this->assertTrue(current_user_can('delete_post', $id));
        $this->assertTrue(current_user_can($cap->create_posts));

        $this->as_role('author');
        $this->assertFalse(current_user_can('edit_post', $id));
    }

    public function test_the_table()
    {
        $this->allow(['editor' => ['edit' => 1]]);
        ob_start();
        Roles::render();
        $html = ob_get_clean();
        $this->assertSame(1, preg_match('/name="yrwp_roles\[editor\]\[edit\]" value="1"\s+checked=/', $html));
        $this->assertSame(0, preg_match('/name="yrwp_roles\[editor\]\[delete\]" value="1"\s+checked=/', $html));
        $this->assertSame(1, preg_match('/name="yrwp_roles\[administrator\]\[edit\]" value="1"\s+checked=\S+\s+disabled=/', $html));
    }
}
