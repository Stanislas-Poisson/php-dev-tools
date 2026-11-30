<?php

declare(strict_types=1);

namespace StanislasPoisson\DevTools;

use NunoMaduro\PhpInsights\Domain\Metrics\Code\Code;
use NunoMaduro\PhpInsights\Domain\Metrics\Style\Style;
use PhpCsFixer\Fixer\DeprecatedFixerInterface;
use PhpCsFixer\FixerFactory;

/**
 * The configuration of PHP Insights of a project: the base configuration of this package, and what the project changes.
 */
final class Insights
{
    /**
     * @param array<string, mixed> $overrides what the project changes. The lists `remove` and `exclude` are added to
     *                                        the ones of the base, the keys of `add`, `config` and `requirements`
     *                                        replace the ones of the base, and any other key replaces the base
     *
     * @return array<string, mixed>
     */
    public static function config(array $overrides = []): array
    {
        /** @var array<string, mixed> $base */
        $base = require __DIR__ . '/../config/phpinsights.php';

        foreach ([
            'remove',
            'exclude',
        ] as $list) {
            $overrides[$list] = array_values(array_unique([
                ...Arrays::strings($base, $list),
                ...Arrays::strings($overrides, $list),
            ]));
        }

        foreach ([
            'add',
            'config',
            'requirements',
        ] as $map) {
            $overrides[$map] = [
                ...Arrays::map($base, $map),
                ...Arrays::map($overrides, $map),
            ];
        }

        return self::withoutDeprecatedFixers([
            ...$base,
            ...$overrides,
        ]);
    }

    /**
     * @param array<array-key, string> $insights
     *
     * @return array<string, list<string>> for each deprecated fixer of the insights, the classes of its successors
     */
    private static function successorsOfDeprecated(array $insights): array
    {
        $factory = new FixerFactory();
        $factory->registerBuiltInFixers();

        $fixers = [];

        foreach ($factory->getFixers() as $fixer) {
            $fixers[$fixer->getName()] = $fixer;
        }

        $successors = [];

        foreach ($fixers as $fixer) {
            if (! $fixer instanceof DeprecatedFixerInterface || ! in_array($fixer::class, $insights, true)) {
                continue;
            }

            $successors[$fixer::class] = array_values(array_map(
                static fn (string $name): string => $fixers[$name]::class,
                array_intersect($fixer->getSuccessorsNames(), array_keys($fixers)),
            ));
        }

        return $successors;
    }

    /**
     * PHP Insights still uses fixers that PHP-CS-Fixer deprecated, and they ask for the old style, against Pint. No
     * deprecated fixer is named in the configuration: every one that a preset uses is removed, and its successors are
     * added, unless the configuration removes them on purpose or the preset already uses them.
     *
     * @param array<string, mixed> $config the base and the overrides, already merged
     *
     * @return array<string, mixed>
     */
    private static function withoutDeprecatedFixers(array $config): array
    {
        $removed = Arrays::strings($config, 'remove');
        $added   = Arrays::map($config, 'add');

        foreach ([
            Style::class => new Style()->getInsights(),
            Code::class  => new Code()->getInsights(),
        ] as $metric => $insights) {
            $successors = self::successorsOfDeprecated($insights);
            $removed    = [...$removed, ...array_keys($successors)];
            $known      = [...$insights, ...Arrays::strings($added, $metric), ...$removed];
            $new        = array_diff(array_merge([], ...array_values($successors)), $known);

            $added[$metric] = [...Arrays::strings($added, $metric), ...array_values(array_unique($new))];
        }

        $config['remove'] = array_values(array_unique($removed));
        $config['add']    = array_filter($added, static fn (mixed $list): bool => [] !== $list);

        return $config;
    }
}
