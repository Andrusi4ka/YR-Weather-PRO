<?php
/**
 * One's own icons are printed in the page as they are: nothing that runs may be left.
 */

use YRWP\Svg;

class Test_YRWP_Svg extends YRWP_TestCase
{
    private function clean(string $inside, string $on_root = ''): string
    {
        return Svg::clean('<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 10 10" ' . $on_root . '>' . $inside . '</svg>');
    }

    public function test_nothing_that_runs_is_left()
    {
        $bad = [
            '<script>alert(1)</script>',
            '<path d="M0 0" onclick=alert(1) />',
            '<path d="M0 0" onclick="alert(1)"/>',
            '<a href="javascript:alert(1)"><path d="M0 0"/></a>',
            '<a xlink:href="java&#10;script:alert(1)"><path d="M0 0"/></a>',
            '<foreignObject><iframe src="javascript:alert(1)"></iframe></foreignObject>',
            '<animate attributeName="href" values="javascript:alert(1)"/>',
            '<set attributeName="onmouseover" to="alert(1)"/>',
            '<use href="https://example.org/x.svg#a"/>',
            '<style>@import url(https://example.org/x.css);</style>',
        ];
        foreach ($bad as $inside) {
            $this->assertSame(0, preg_match('/script|alert|iframe|example\.org|\son\w+=/i', $this->clean($inside)), $inside);
        }
        $this->assertStringNotContainsString('alert', $this->clean('<path d="M0 0"/>', 'onload="alert(1)"'));
    }

    public function test_a_drawing_stays()
    {
        $clean = $this->clean('<defs><linearGradient id="a"><stop offset="0" stop-color="#fff"/></linearGradient></defs><path d="M1 2" fill="url(#a)"/><use xlink:href="#a"/>');
        foreach (['viewBox="0 0 10 10"', 'linearGradient', 'stop-color="#fff"', 'd="M1 2"', 'fill="url(#a)"', 'href="#a"'] as $part) {
            $this->assertStringContainsString($part, $clean);
        }
    }

    public function test_not_a_drawing()
    {
        foreach (['', 'text', '<html><body></body></html>', '<svg'] as $raw) {
            $this->assertSame('', Svg::clean($raw), $raw);
        }
    }

    public function test_the_built_in_icons_keep_their_shapes()
    {
        $shapes = '/<(path|circle|rect|ellipse|polygon|line|use|g)\b/';
        $files = array_merge(glob(YRWP_PATH . 'assets/icons/details/*.svg'), glob(YRWP_PATH . 'assets/icons/weather/svg/*.svg'));
        $this->assertGreaterThan(40, count($files));
        foreach ($files as $file) {
            $raw = file_get_contents($file);
            $this->assertSame(preg_match_all($shapes, $raw), preg_match_all($shapes, Svg::clean($raw)), basename($file));
        }
    }
}
