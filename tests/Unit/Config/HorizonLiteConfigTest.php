<?php

declare(strict_types=1);

function horizonConfig(?string $lite): array
{
    $lite === null ? putenv('HORIZON_LITE') : putenv("HORIZON_LITE={$lite}");

    try {
        return require dirname(__DIR__, 3).'/config/horizon.php';
    } finally {
        putenv('HORIZON_LITE');
    }
}

test('horizon keeps its full supervisor layout by default', function () {
    $config = horizonConfig(null);

    expect(count($config['defaults']))->toBeGreaterThan(1)
        ->and($config['defaults'])->not->toHaveKey('lite');
});

test('lite mode runs a single worker that serves every queue', function () {
    $full = horizonConfig(null);
    $lite = horizonConfig('true');

    $allQueues = collect($full['defaults'])->pluck('queue')->flatten()->unique()->values()->all();

    expect($lite['defaults'])->toHaveCount(1)
        ->and($lite['defaults']['lite']['maxProcesses'])->toBe(1)
        ->and($lite['defaults']['lite']['minProcesses'])->toBe(1)
        ->and($lite['defaults']['lite']['queue'])->toEqualCanonicalizing($allQueues)
        ->and($lite['environments']['production'])->toBe(['lite' => []]);
});
