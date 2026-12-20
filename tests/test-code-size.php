<?php
/**
 * The plugin's own code stays in small pieces: files of at most 400 lines,
 * functions of at most 60 (the rule for every plugin of Relevant AS).
 */

class Test_YRWP_Code_Size extends YRWP_TestCase
{
    const MAX_FILE = 400;
    const MAX_FUNCTION = 60;

    /** @return string[] The plugin's PHP files, without vendor, beacon and tests. */
    private function files(): array
    {
        $files = glob(YRWP_PATH . '*.php');
        foreach (['includes', 'templates'] as $folder) {
            $all = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(YRWP_PATH . $folder, FilesystemIterator::SKIP_DOTS));
            foreach ($all as $file) {
                if ($file->getExtension() === 'php') {
                    $files[] = $file->getPathname();
                }
            }
        }

        return $files;
    }

    /** @return string[] The functions that are too long, a closure as a part of the one it is in. */
    private function long_functions(string $path): array
    {
        $tokens = token_get_all(file_get_contents($path));
        $long = [];
        $line = 1;
        $open = null; // The function being read: [name, its line, braces open].
        foreach ($tokens as $i => $token) {
            $text = is_array($token) ? $token[1] : $token;
            if (!$open && is_array($token) && $token[0] === T_FUNCTION && is_array($tokens[$i + 2]) && $tokens[$i + 2][0] === T_STRING) {
                $open = [$tokens[$i + 2][1], $line, 0];
            } elseif ($open && ($text === '{' || (is_array($token) && in_array($token[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true)))) {
                ++$open[2];
            } elseif ($open && $token === '}' && --$open[2] === 0) {
                if ($line - $open[1] + 1 > self::MAX_FUNCTION) {
                    $long[] = $open[0] . '(): ' . ($line - $open[1] + 1);
                }
                $open = null;
            }
            $line += substr_count($text, "\n");
        }

        return $long;
    }

    public function test_files_and_functions_are_small()
    {
        $files = $this->files();
        $this->assertGreaterThan(40, count($files));
        foreach ($files as $path) {
            $this->assertLessThanOrEqual(self::MAX_FILE, count(file($path)), $path);
            $this->assertSame([], $this->long_functions($path), $path);
        }
    }

    public function test_scripts_and_styles_are_small()
    {
        $files = array_merge(glob(YRWP_PATH . 'assets/*.js'), glob(YRWP_PATH . 'assets/style/*.css'), glob(YRWP_PATH . 'assets/style/templates/*.css'));
        $this->assertGreaterThan(10, count($files));
        foreach ($files as $path) {
            $this->assertLessThanOrEqual(self::MAX_FILE, count(file($path)), $path);
        }
    }
}
