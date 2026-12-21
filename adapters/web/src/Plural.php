<?php

declare(strict_types=1);

namespace Tempora\Web;

/** Calcula qué plural toca con la regla que trae cada .po («n%10==1 && n%100!=11 ? 0 : 1»), sin ejecutar código ajeno. */
final class Plural
{
    private const LEVELS = [['||'], ['&&'], ['==', '!='], ['<=', '>=', '<', '>'], ['+', '-'], ['*', '/', '%']];
    private const TOKEN = '\d+|n|[=!<>]=|\|\||&&|[-+*\/%<>()!?:]';

    /** @param list<string> $tokens */
    private function __construct(private array $tokens, private int $n) {}

    public static function form(string $rule, int $n): int
    {
        if (preg_match('/^(?:\s|' . self::TOKEN . ')+$/D', $rule) !== 1) {
            return $n === 1 ? 0 : 1;
        }
        preg_match_all('/' . self::TOKEN . '/', $rule, $m);
        try {
            return max(0, (new self($m[0], abs($n)))->choice());
        } catch (\Throwable) {
            return $n === 1 ? 0 : 1;
        }
    }

    private function choice(): int
    {
        $test = $this->level(0);
        if (!$this->take('?')) {
            return $test;
        }
        $yes = $this->choice();
        $this->take(':') || throw new \UnexpectedValueException();
        $no = $this->choice();

        return $test !== 0 ? $yes : $no;
    }

    private function level(int $i): int
    {
        if (!isset(self::LEVELS[$i])) {
            return $this->value();
        }
        $a = $this->level($i + 1);
        while (in_array($this->tokens[0] ?? '', self::LEVELS[$i], true)) {
            $op = array_shift($this->tokens);
            $b = $this->level($i + 1);
            $a = (int) match ($op) {
                '||' => $a || $b, '&&' => $a && $b, '==' => $a === $b, '!=' => $a !== $b,
                '<=' => $a <= $b, '>=' => $a >= $b, '<' => $a < $b, '>' => $a > $b,
                '+' => $a + $b, '-' => $a - $b, '*' => $a * $b, '/' => intdiv($a, $b), '%' => $a % $b,
            };
        }

        return $a;
    }

    private function value(): int
    {
        if ($this->take('!')) {
            return (int) !$this->value();
        }
        if ($this->take('(')) {
            $value = $this->choice();
            $this->take(')') || throw new \UnexpectedValueException();

            return $value;
        }
        $token = array_shift($this->tokens) ?? throw new \UnexpectedValueException();

        return $token === 'n' ? $this->n : (ctype_digit($token) ? (int) $token : throw new \UnexpectedValueException());
    }

    private function take(string $token): bool
    {
        if (($this->tokens[0] ?? '') !== $token) {
            return false;
        }
        array_shift($this->tokens);

        return true;
    }
}
