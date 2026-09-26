<?php

namespace App\Support;

use Illuminate\Contracts\Translation\Loader;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Keeps each language in a single lang/{locale}.json file.
 *
 * Laravel reads some lines as whole groups (e.g. the validator asks for the
 * `validation.attributes` array), which a flat JSON file can't answer. This
 * loader also serves dotted JSON keys such as "validation.attributes.phone"
 * as that group, so translators never need a lang/{locale}/*.php folder.
 */
class JsonGroupTranslationLoader implements Loader
{
    public function __construct(private Loader $loader) {}

    public function load($locale, $group, $namespace = null)
    {
        $lines = $this->loader->load($locale, $group, $namespace);

        if ($group === '*' || ($namespace !== null && $namespace !== '*')) {
            return $lines;
        }

        $fromJson = collect($this->loader->load($locale, '*', '*'))
            ->filter(fn ($line, $key) => Str::startsWith($key, $group.'.'))
            ->mapWithKeys(fn ($line, $key) => [Str::after($key, $group.'.') => $line])
            ->all();

        return array_replace_recursive($lines, Arr::undot($fromJson));
    }

    public function addNamespace($namespace, $hint)
    {
        $this->loader->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path)
    {
        $this->loader->addJsonPath($path);
    }

    public function namespaces()
    {
        return $this->loader->namespaces();
    }
}
