<?php

declare(strict_types=1);

namespace App\Messages\Translations\Queries;

use Hyperdrive\Message;
use Illuminate\Support\Arr;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Compares the translation keys code uses with the lang files.
 *
 * - undefined: keys code uses that the English files don't define, so the page
 *   would show the raw key.
 * - locales: per language, English keys not translated yet (they fall back to
 *   English) and orphaned keys English no longer has (usually reworded text).
 *
 * Keys are "group.Line", or "slug::group.Line" for a plugin. Svelte and JS t('Line')
 * calls have no group: they must be in `common` or, on a Svelte page, in the group
 * named after the page's folder (see isFrontEndLineDefined).
 * $date->localFormat('M j, Y') uses the key "formats.M j, Y".
 *
 * A key picked in code and passed to __() through a variable (a `match` arm, a
 * label array) is found as a PHP string literal that reads like a key: it starts
 * with an English group and its line isn't lowercase-dotted, which is how route,
 * view and config names look ('events.list', 'admin.troopers.index').
 *
 * @method static array call(array $lang_paths, array $code_paths)
 */
final class GetTranslationReport extends Message
{
    private const string FALLBACK = 'en';

    private const string PHP_CALL = '/(?:\b__|\btrans|\btrans_choice|@lang|Lang::get|Lang::choice)\(\s*'
        ."(['\"])((?:\\\\.|(?!\\1).)*)\\1/s";

    private const string JS_CALL = '/(?<![\w.$])t\(\s*([\'"`])((?:\\\\.|(?!\1).)*)\1/s';

    private const string LOCAL_FORMAT_CALL = '/->localFormat\(\s*'
        ."(['\"])((?:\\\\.|(?!\\1).)*)\\1/s";

    private const string KEY_LITERAL = '/([\'"])((?:[a-z0-9_-]+::)?[a-z0-9_-]+\.(?:\\\\.|(?!\1)[^\n])+)\1/';

    private const string NAME_LIKE_LINE = '/^[a-z0-9_.*-]+$/';

    private const string GROUPED_KEY = '/^(?:([a-z0-9_-]+)::)?([a-z0-9_-]+)\.(.+)$/s';

    /**
     * @param  array<string, string>  $lang_paths  namespace ('' for core) => lang folder
     * @param  array<int, string>  $code_paths  folders to scan for translation calls
     */
    public function __construct(
        private readonly array $lang_paths,
        private readonly array $code_paths,
    ) {}

    /**
     * @return array{
     *     undefined: array<string, array<int, string>>,
     *     total: int,
     *     locales: array<string, array{
     *         translated: int,
     *         missing: array<int, string>,
     *         orphaned: array<int, string>
     *     }>
     * }
     */
    public function handle(): array
    {
        $lines = $this->loadLines();
        $english = $lines[self::FALLBACK] ?? [];

        $locales = [];

        foreach (Arr::except($lines, self::FALLBACK) as $locale => $translated)
        {
            $locales[$locale] = [
                'translated' => count(array_intersect_key($translated, $english)),
                'missing' => array_keys(array_diff_key($english, $translated)),
                'orphaned' => array_keys(array_diff_key($translated, $english)),
            ];
        }

        ksort($locales);

        return [
            'undefined' => $this->findUndefined($english),
            'total' => count($english),
            'locales' => $locales,
        ];
    }

    /**
     * @return array<string, array<string, string>> locale => full key => line
     */
    private function loadLines(): array
    {
        $lines = [];

        foreach ($this->lang_paths as $namespace => $path)
        {
            foreach (glob(rtrim($path, '/').'/*/*.php') ?: [] as $file)
            {
                $locale = basename(dirname($file));
                $group = basename($file, '.php');
                $prefix = ($namespace === '' ? '' : "{$namespace}::")."{$group}.";
                $lines[$locale] ??= [];

                foreach ($this->readGroup($file) as $key => $line)
                {
                    $lines[$locale][$prefix.$key] = $line;
                }
            }
        }

        return $lines;
    }

    /**
     * @return array<string, string>
     */
    private function readGroup(string $file): array
    {
        $group = require $file;

        if (!is_array($group))
        {
            return [];
        }

        return array_filter(
            $this->flatten($group),
            fn (mixed $line): bool => is_string($line)
        );
    }

    /**
     * Like Arr::dot, but keeps keys that contain periods ("Saved. Thanks!") whole.
     *
     * @param  array<array-key, mixed>  $group
     * @return array<string, mixed>
     */
    private function flatten(array $group, string $prefix = ''): array
    {
        $flat = [];

        foreach ($group as $key => $value)
        {
            if (is_array($value))
            {
                $flat += $this->flatten($value, $prefix.$key.'.');

                continue;
            }

            $flat[$prefix.$key] = $value;
        }

        return $flat;
    }

    /**
     * @param  array<string, string>  $english
     * @return array<string, array<int, string>> key => files using it
     */
    private function findUndefined(array $english): array
    {
        $groups_by_line = [];
        $groups = [];

        foreach (array_keys($english) as $key)
        {
            [$group, $line] = self::splitKey($key);
            $groups_by_line[$line][$group] = true;
            $groups[$group] = true;
        }

        $undefined = [];

        foreach ($this->findUsages($groups) as [$key, $is_grouped, $file])
        {
            $is_defined = $is_grouped
                ? isset($english[$key])
                : $this->isFrontEndLineDefined($groups_by_line[$key] ?? [], $file);

            if (!$is_defined)
            {
                $undefined[$key][] = $file;
            }
        }

        ksort($undefined);

        return array_map(fn (array $files): array => array_values(array_unique($files)), $undefined);
    }

    /**
     * A Svelte page only gets `common` plus the group named after its route, which
     * matches its folder (resources/svelte/pages/account → account). Shared Svelte
     * components and plain JS only get `common`. Plugin front ends may use any group.
     *
     * @param  array<string, true>  $groups  groups whose English file has the line
     */
    private function isFrontEndLineDefined(array $groups, string $file): bool
    {
        if (preg_match('#resources/svelte/pages/([^/]+)/#', $file, $page) === 1)
        {
            return isset($groups['common']) || isset($groups[$page[1]]);
        }

        if (preg_match('#^resources/(svelte|js)/#', $file) === 1)
        {
            return isset($groups['common']);
        }

        return $groups !== [];
    }

    /**
     * @param  array<string, true>  $groups  English groups ("events", "discord::admin")
     * @return array<int, array{0: string, 1: bool, 2: string}> [key, is grouped, relative file]
     */
    private function findUsages(array $groups): array
    {
        $usages = [];

        foreach ($this->codeFiles() as $file)
        {
            $is_php = str_ends_with($file, '.php');
            $source = (string) file_get_contents($file);
            $relative = str_replace(self::slashes(base_path()).'/', '', $file);

            foreach ($this->extractKeys($source, $is_php ? self::PHP_CALL : self::JS_CALL) as $key)
            {
                $is_grouped = $is_php && preg_match(self::GROUPED_KEY, $key) === 1;

                if ($is_php && !$is_grouped)
                {
                    continue;
                }

                $usages[] = [$key, $is_grouped, $relative];
            }

            foreach ($is_php ? $this->extractKeys($source, self::LOCAL_FORMAT_CALL) : [] as $format)
            {
                $usages[] = ["formats.{$format}", true, $relative];
            }

            foreach ($is_php ? $this->extractKeys($source, self::KEY_LITERAL) : [] as $literal)
            {
                [$group, $line] = self::splitKey($literal);

                if (isset($groups[$group]) && preg_match(self::NAME_LIKE_LINE, $line) !== 1)
                {
                    $usages[] = [$literal, true, $relative];
                }
            }
        }

        return $usages;
    }

    /**
     * @return array{0: string, 1: string} ["slug::group" or "group", line]
     */
    private static function splitKey(string $key): array
    {
        preg_match(self::GROUPED_KEY, $key, $parts);

        return [($parts[1] === '' ? '' : "{$parts[1]}::").$parts[2], $parts[3]];
    }

    /**
     * Literal keys only: a key built from variables can't be checked here.
     *
     * @return array<int, string>
     */
    private function extractKeys(string $source, string $pattern): array
    {
        preg_match_all($pattern, $source, $matches, PREG_SET_ORDER);

        $keys = [];

        foreach ($matches as $match)
        {
            $is_dynamic = $match[1] !== "'" && (str_contains($match[2], '$') || $match[1] === '`');

            if (!$is_dynamic)
            {
                $keys[] = stripcslashes($match[2]);
            }
        }

        return $keys;
    }

    /**
     * @return array<int, string>
     */
    private function codeFiles(): array
    {
        $files = [];

        foreach (array_filter($this->code_paths, 'is_dir') as $path)
        {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
                $path,
                RecursiveDirectoryIterator::SKIP_DOTS
            ));

            foreach ($iterator as $file)
            {
                if (preg_match('/\.(php|svelte|ts|js)$/', $file->getFilename()) === 1)
                {
                    $files[] = self::slashes($file->getPathname());
                }
            }
        }

        sort($files);

        return $files;
    }

    /**
     * Windows paths use backslashes; the page-group and relative-path checks expect /.
     */
    private static function slashes(string $path): string
    {
        return str_replace('\\', '/', $path);
    }
}
