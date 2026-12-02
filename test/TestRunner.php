<?php

declare(strict_types=1);

class TestRunner
{
    private int $passed = 0;
    private int $failed = 0;
    /** @var string[] */
    private array $failures = [];

    public function run(string $suiteName, array $tests): void
    {
        echo "== {$suiteName} ==\n";
        foreach ($tests as $name => $callable) {
            try {
                $callable($this);
                $this->passed++;
                echo "  [PASS] {$name}\n";
            } catch (Throwable $e) {
                $this->failed++;
                $message = "{$suiteName}::{$name} - {$e->getMessage()}";
                $this->failures[] = $message;
                echo "  [FAIL] {$name}: {$e->getMessage()}\n";
            }
        }
        echo "\n";
    }

    public function assertTrue(mixed $condition, string $message = 'Expected true'): void
    {
        if ($condition !== true) {
            throw new RuntimeException($message);
        }
    }

    public function assertFalse(mixed $condition, string $message = 'Expected false'): void
    {
        if ($condition !== false) {
            throw new RuntimeException($message);
        }
    }

    public function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            $prefix = $message !== '' ? $message . ': ' : '';
            throw new RuntimeException(
                $prefix . 'Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)
            );
        }
    }

    public function assertEquals(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected != $actual) {
            $prefix = $message !== '' ? $message . ': ' : '';
            throw new RuntimeException(
                $prefix . 'Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)
            );
        }
    }

    public function assertNull(mixed $actual, string $message = 'Expected null'): void
    {
        if ($actual !== null) {
            throw new RuntimeException($message . ', got ' . var_export($actual, true));
        }
    }

    public function assertEmpty(mixed $actual, string $message = 'Expected empty value'): void
    {
        if (!empty($actual)) {
            throw new RuntimeException($message . ', got ' . var_export($actual, true));
        }
    }

    public function assertNotEmpty(mixed $actual, string $message = 'Expected non-empty value'): void
    {
        if (empty($actual)) {
            throw new RuntimeException($message);
        }
    }

    public function assertArrayHasKey(string|int $key, array $array, string $message = ''): void
    {
        if (!array_key_exists($key, $array)) {
            $prefix = $message !== '' ? $message . ': ' : '';
            throw new RuntimeException($prefix . "Missing expected key '{$key}'");
        }
    }

    public function assertArrayNotHasKey(string|int $key, array $array, string $message = ''): void
    {
        if (array_key_exists($key, $array)) {
            $prefix = $message !== '' ? $message . ': ' : '';
            throw new RuntimeException($prefix . "Unexpected key '{$key}' present");
        }
    }

    public function summary(): int
    {
        $total = $this->passed + $this->failed;
        echo "Summary: {$this->passed}/{$total} passed, {$this->failed} failed.\n";

        if ($this->failed > 0) {
            echo "\nFailures:\n";
            foreach ($this->failures as $failure) {
                echo " - {$failure}\n";
            }
            return 1;
        }

        return 0;
    }
}
