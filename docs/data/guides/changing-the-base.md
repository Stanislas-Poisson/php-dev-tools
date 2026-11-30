---
title: Changing the base
description: How a project changes the base of Pint, Rector and PHP Insights without copying the rules of the package.
---

A project writes only what is its own: an exclusion that is justified, a path, a rule it changes. Each tool has its own way to do it.

## Pint

Pint cannot extend another file, and the editor reads only the `pint.json` of the project. So the `pint.json` of a project is a **copy** of `config/pint.json`, the file of this package (`stubs/pint.json` is the same file). The editor then applies the rules without any setting.

The copy is brought up to date when this package changes, and checked against the base: the command that does it comes with the package of the commands. A project that has to change a rule keeps its changes apart, and the copy is generated from the base and from them.

Here is the format that `Pint::merge()` understands. Its `rules` replace the ones of the base by name, and the `exclude` of its `finder` is added to the one of the base (`build` and `vendor` are always excluded):

```json
{
  "rules": {
    "yoda_style": false
  },
  "finder": {
    "exclude": ["data"]
  }
}
```

`Pint::write($root)` merges the base and the file of the project, and writes the result in `build/pint.json`.

## Rector

```php
use StanislasPoisson\DevTools\Rector;

return Rector::configure(__DIR__, php: '8.4')
    ->withSkip([SomeRector::class => [__DIR__ . '/src/Entity']]);
```

`Rector::configure()` returns the builder of Rector, with the sets of `laravel-dev-tools` for the version of PHP and without the Laravel ones. The directories are `src` and `tests`, and the ones that do not exist are left out.

## PHP Insights

```php
use StanislasPoisson\DevTools\Insights;

return Insights::config([
    'exclude' => ['config/reference.php'],
    'config'  => [
        SomeSniff::class => ['exclude' => ['src/Models']],
    ],
]);
```

The lists `remove` and `exclude` are added to the ones of the base. The keys of `add`, `config` and `requirements` replace the ones of the base. Any other key replaces the base. The base asks for 100 % everywhere, and removes the rules that contradict Pint.

A file must not be excluded to hide an error: write why next to each exclusion.

### Deprecated fixers

PHP Insights uses some fixers that PHP-CS-Fixer deprecated, and they ask for the old style, against Pint. `Insights::config()` finds them itself: it removes each deprecated fixer that the presets use and adds its successors, unless the base removes them on purpose. No deprecated class is named in the configuration, so nothing breaks when PHP Insights drops them.
