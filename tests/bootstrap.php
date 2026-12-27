<?php

declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $prefix = 'UniRate\\FlarumCurrency\\';
    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

final class ArrayCache implements UniRate\FlarumCurrency\RateCache
{
    public array $items = [];
    public array $ttls = [];

    public function get(string $key): ?array
    {
        return $this->items[$key] ?? null;
    }

    public function put(string $key, array $rates, int $seconds): void
    {
        $this->items[$key] = $rates;
        $this->ttls[$key] = $seconds;
    }
}

$GLOBALS['checks'] = 0;
$GLOBALS['failures'] = 0;

function check(string $name, bool $ok): void
{
    $GLOBALS['checks']++;
    if (!$ok) {
        $GLOBALS['failures']++;
        fwrite(STDERR, "FAIL: $name\n");
    }
}

function done(): never
{
    printf("%d checks, %d failures\n", $GLOBALS['checks'], $GLOBALS['failures']);
    exit($GLOBALS['failures'] === 0 ? 0 : 1);
}
