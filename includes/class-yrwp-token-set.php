<?php

namespace YRWP;

if (!defined('ABSPATH')) exit;

/**
 * Tokens of one's own HTML and their values. A value is worked out when the
 * template has its token, and once: there are some forty in a set, each for
 * every hour or day.
 */
class Token_Set implements \ArrayAccess
{
    /** @var array token => HTML, or a closure that gives it. */
    private $tokens;

    public function __construct(array $tokens)
    {
        $this->tokens = $tokens;
    }

    public function offsetExists($token): bool
    {
        return isset($this->tokens[$token]);
    }

    #[\ReturnTypeWillChange]
    public function offsetGet($token)
    {
        $value = $this->tokens[$token] ?? '';
        if ($value instanceof \Closure) {
            $value = $this->tokens[$token] = (string) $value();
        }

        return $value;
    }

    public function offsetSet($token, $value): void
    {
        $this->tokens[$token] = $value;
    }

    public function offsetUnset($token): void
    {
        unset($this->tokens[$token]);
    }
}
