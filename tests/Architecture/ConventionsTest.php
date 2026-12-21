<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use App\Presentation\Cli\Cli;
use App\Presentation\Http\Api;
use Behat\Config\Config;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionMethod;
use ReflectionNamedType;
use SplFileInfo;
use Turnout\Pipeline\Pipeline;

use function Safe\file_get_contents;
use function Safe\glob;
use function Safe\json_decode;
use function Safe\preg_match;
use function Safe\preg_replace;
use function Safe\preg_split;

/**
 * The project's conventions, checked: which files a use case, an endpoint and a command have, and
 * where each is named. Nothing is found by scanning when the application runs (`Api` and `Cli` list
 * their classes by hand, `behat.php` its contexts), so a file written and not named is easy to
 * miss; these tests name it. Then what the tests themselves need: a contract test for each faked
 * interface, features that open with their rules in the business's words, and the CI jobs the
 * repository's ruleset requires. Each failure says the file to add or the line to write. The
 * project owns them: a project that drops a convention deletes its test.
 */
final class ConventionsTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../..';

    /**
     * Words of the ways in and of the stores, which a scenario in the business's words has no use
     * for. Matched as whole words, in any case. A word that is the business's own (an API that is
     * the product) comes off the list.
     */
    private const array TECHNICAL_WORDS = [
        'HTTP',
        'endpoint',
        'status code',
        'JSON',
        'URL',
        'cookie',
        'console',
        'command line',
        'exit code',
        'database',
        'SQL',
        'container',
    ];

    public function testEveryUseCaseHasItsFeature(): void
    {
        $missing = [];
        foreach (self::useCases() as $useCase) {
            $feature = 'features/' . self::snakeCase($useCase) . '.feature';
            if (!is_file(self::ROOT . '/' . $feature)) {
                $missing[] = "the use case {$useCase} has no feature: add {$feature}, its scenarios";
            }
        }

        self::assertSame([], $missing);
    }

    public function testEveryUseCaseHasItsContext(): void
    {
        $missing = [];
        foreach (self::useCases() as $useCase) {
            $context = "tests/Application/{$useCase}Context.php";
            if (!is_file(self::ROOT . '/' . $context)) {
                $missing[] = "the use case {$useCase} has no context: add {$context}, the steps of its feature";
            }
        }

        self::assertSame([], $missing);
    }

    public function testEveryContextIsListedInBehat(): void
    {
        $listed = self::contextsInBehat();
        $missing = [];
        foreach (self::files('tests/Application', 'Context.php') as $file) {
            $context = self::classOf($file);
            if (!in_array($context, $listed, true)) {
                $missing[] = "{$file} is not run: add " . self::shortName($context) . '::class to withContexts(...)'
                    . ' in behat.php';
            }
        }

        self::assertSame([], $missing);
    }

    public function testEveryEndpointIsNamedInApi(): void
    {
        $named = new Api()->pipeline()->unresolved();
        $missing = [];
        foreach (self::files('src/Presentation/Http', 'Endpoint.php') as $file) {
            $endpoint = self::classOf($file);
            if (!in_array($endpoint, $named, true)) {
                $missing[] = "{$file} answers no request: add " . self::shortName($endpoint) . '::class to'
                    . ' Pipeline::choose(...) in src/Presentation/Http/Api.php';
            }
        }

        self::assertSame([], $missing);
    }

    public function testEveryCommandIsListedInCli(): void
    {
        $listed = new Cli()->commands();
        $missing = [];
        foreach (self::files('src/Presentation/Cli', 'Command.php') as $file) {
            $command = self::classOf($file);
            if (!in_array($command, $listed, true)) {
                $missing[] = "{$file} is not a command yet: add " . self::shortName($command) . '::class to'
                    . ' commands() in src/Presentation/Cli/Cli.php';
            }
        }

        self::assertSame([], $missing);
    }

    public function testEveryEndpointHasAPortTest(): void
    {
        self::assertSame([], self::withoutPortTest('src/Presentation/Http', 'Endpoint.php', 'tests/Ports/Http'));
    }

    public function testEveryCommandHasAPortTest(): void
    {
        self::assertSame([], self::withoutPortTest('src/Presentation/Cli', 'Command.php', 'tests/Ports/Cli'));
    }

    /**
     * An interface the application tests fake (tests/services.php swaps in an adapter of
     * `src/Infrastructure/` for it) has a contract test running the same cases over each of its
     * adapters: otherwise the scenarios can pass on a fake that behaves unlike the real one. A
     * contract test names an adapter by importing it.
     */
    public function testEveryFakedInterfaceHasAContractTest(): void
    {
        $contractTests = '';
        foreach (self::files('tests/Contract', 'Test.php') as $file) {
            $contractTests .= file_get_contents(self::ROOT . '/' . $file);
        }

        $missing = [];
        foreach (self::fakedInterfaces() as $interface => $fake) {
            foreach (self::adaptersOf($interface) as $adapter) {
                if (!str_contains($contractTests, "use {$adapter};")) {
                    $missing[] = "{$interface} is faked by " . self::shortName($fake) . ' in tests/services.php,'
                        . " but {$adapter} is in no contract test: add it to the data provider of a test in"
                        . ' tests/Contract/, beside the fake';
                }
            }
        }

        self::assertSame([], $missing);
    }

    public function testEveryFeatureOpensWithItsRules(): void
    {
        $missing = [];
        foreach (self::files('features', '.feature') as $file) {
            $text = file_get_contents(self::ROOT . '/' . $file);
            $opening = preg_split('/^\s*(Background|Scenario|Scenario Outline|Example|Rule):/m', $text, 2)[0];
            if (preg_match('/^\s*Rules:\s*$/m', $opening) !== 1) {
                $missing[] = "{$file} doesn't open with its rules: under the feature's title, before the first"
                    . ' scenario, write a `Rules:` line and one `- ` line for each rule';
            }
        }

        self::assertSame([], $missing);
    }

    public function testTheFeaturesAreInTheBusinesssWords(): void
    {
        $found = [];
        foreach (self::files('features', '.feature') as $file) {
            $lines = explode("\n", file_get_contents(self::ROOT . '/' . $file));
            foreach ($lines as $index => $line) {
                if (preg_match('/^\s*#/', $line) === 1) {
                    continue;
                }
                foreach (self::TECHNICAL_WORDS as $word) {
                    if (preg_match('/\b' . preg_quote($word, '/') . '\b/i', $line) === 1) {
                        $found[] = "{$file}:" . ($index + 1) . " says \"{$word}\": scenarios are in the business's"
                            . ' words, no way in and no store (a word that is the business\'s own comes off'
                            . ' TECHNICAL_WORDS)';
                    }
                }
            }
        }

        self::assertSame([], $found);
    }

    /**
     * The checks `.github/ci-ruleset.json` requires are the jobs of `.github/workflows/ci.yml`, by
     * name: a job left out lets a pull request merge with it failing, a check no job gives blocks
     * every pull request. Both are run on every pull request.
     */
    public function testTheRulesetRequiresEveryCiJob(): void
    {
        self::assertSame(
            self::ciJobs(),
            self::requiredChecks(),
            'the required_status_checks of .github/ci-ruleset.json are not the job names of'
                . ' .github/workflows/ci.yml: change the ruleset to match (and on GitHub, the repository\'s'
                . ' "CI must pass" ruleset)',
        );
    }

    /**
     * The classes ending in `$suffix` under `$folder` with no `<Class>Test.php` in `$tests`.
     *
     * @return list<string>
     */
    private static function withoutPortTest(string $folder, string $suffix, string $tests): array
    {
        $missing = [];
        foreach (self::files($folder, $suffix) as $file) {
            $test = $tests . '/' . self::shortName(self::classOf($file)) . 'Test.php';
            if (!is_file(self::ROOT . '/' . $test)) {
                $missing[] = "{$file} has no port test: add {$test}";
            }
        }

        return $missing;
    }

    /**
     * The use cases: each a class `App\Application\<UseCase>\<UseCase>` whose `__invoke()` gives a
     * pipeline. Shared code is not one, a class named like its folder included (a service the
     * folder's use cases share).
     *
     * @return list<string>
     */
    private static function useCases(): array
    {
        $useCases = [];
        foreach (glob(self::ROOT . '/src/Application/*', GLOB_ONLYDIR) as $folder) {
            $name = basename($folder);
            $class = "App\\Application\\{$name}\\{$name}";
            if (is_file("{$folder}/{$name}.php") && self::givesAPipeline($class)) {
                $useCases[] = $name;
            }
        }

        return $useCases;
    }

    /** Whether the class's `__invoke()` gives a pipeline: what makes it a use case. */
    private static function givesAPipeline(string $class): bool
    {
        if (!class_exists($class) || !method_exists($class, '__invoke')) {
            return false;
        }
        $type = new ReflectionMethod($class, '__invoke')->getReturnType();

        return $type instanceof ReflectionNamedType && $type->getName() === Pipeline::class;
    }

    /**
     * What tests/services.php swaps in for an interface: an adapter of `src/Infrastructure/`, by
     * class name. Other definitions (a closure, null, a class of the tests) fake nothing to check.
     *
     * @return array<class-string, class-string> the interface, its fake
     */
    private static function fakedInterfaces(): array
    {
        $services = require self::ROOT . '/tests/services.php';
        self::assertIsArray($services);

        $faked = [];
        foreach ($services as $interface => $definition) {
            if (
                is_string($interface) && interface_exists($interface)
                && is_string($definition) && class_exists($definition)
                && str_starts_with($definition, 'App\\Infrastructure\\')
            ) {
                $faked[$interface] = $definition;
            }
        }

        return $faked;
    }

    /**
     * The classes of `src/Infrastructure/` implementing `$interface`: the fake and the real ones.
     *
     * @return list<class-string>
     */
    private static function adaptersOf(string $interface): array
    {
        $adapters = [];
        foreach (self::files('src/Infrastructure', '.php') as $file) {
            $class = self::classOf($file);
            if (class_exists($class) && is_subclass_of($class, $interface)) {
                $adapters[] = $class;
            }
        }

        return $adapters;
    }

    /**
     * The jobs of the application's workflow, by the name a check takes (`name:`, else the job's
     * key), sorted. Read line by line: a job is a key indented by two spaces under `jobs:`.
     *
     * @return list<string>
     */
    private static function ciJobs(): array
    {
        $names = [];
        $inJobs = false;
        $job = null;
        foreach (explode("\n", file_get_contents(self::ROOT . '/.github/workflows/ci.yml')) as $line) {
            if (trim($line) === '' || preg_match('/^\s*#/', $line) === 1) {
                continue;
            }
            if (preg_match('/^\S/', $line) === 1) {
                $inJobs = rtrim($line) === 'jobs:';
                continue;
            }
            if (!$inJobs) {
                continue;
            }
            // Safe's preg_match() loses PHPStan's knowledge of the matches: the group is asserted
            if (preg_match('/^  ([\w-]+):\s*$/', $line, $key) === 1) {
                self::assertArrayHasKey(1, $key);
                $job = $key[1];
                $names[$job] = $job;
            } elseif ($job !== null && preg_match('/^    name:\s*(.+?)\s*$/', $line, $name) === 1) {
                self::assertArrayHasKey(1, $name);
                $names[$job] = trim($name[1], '\'"');
            }
        }
        $names = array_values($names);
        sort($names);

        return $names;
    }

    /** @return list<string> the checks `.github/ci-ruleset.json` requires, sorted */
    private static function requiredChecks(): array
    {
        $ruleset = json_decode(file_get_contents(self::ROOT . '/.github/ci-ruleset.json'), true);
        self::assertIsArray($ruleset);
        $rules = $ruleset['rules'] ?? [];
        self::assertIsArray($rules);

        $checks = [];
        foreach ($rules as $rule) {
            self::assertIsArray($rule);
            if (($rule['type'] ?? null) !== 'required_status_checks') {
                continue;
            }
            $parameters = $rule['parameters'] ?? [];
            self::assertIsArray($parameters);
            $required = $parameters['required_status_checks'] ?? [];
            self::assertIsArray($required);
            foreach ($required as $check) {
                self::assertIsArray($check);
                self::assertIsString($check['context'] ?? null);
                $checks[] = $check['context'];
            }
        }
        sort($checks);

        return $checks;
    }

    /** @return list<string> the contexts of every suite in behat.php */
    private static function contextsInBehat(): array
    {
        $config = require self::ROOT . '/behat.php';
        self::assertInstanceOf(Config::class, $config);

        $contexts = [];
        foreach ($config->toArray() as $profile) {
            self::assertIsArray($profile);
            $suites = $profile['suites'] ?? [];
            self::assertIsArray($suites);
            foreach ($suites as $suite) {
                self::assertIsArray($suite);
                $listed = $suite['contexts'] ?? [];
                self::assertIsArray($listed);
                foreach ($listed as $context) {
                    self::assertIsString($context);
                    $contexts[] = $context;
                }
            }
        }

        return $contexts;
    }

    /**
     * The files under `$folder` (relative to the project, subfolders included) whose name ends in
     * `$suffix`, as paths relative to the project, sorted.
     *
     * @return list<string>
     */
    private static function files(string $folder, string $suffix): array
    {
        $files = [];
        $found = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(self::ROOT . '/' . $folder, RecursiveDirectoryIterator::SKIP_DOTS),
        );
        foreach ($found as $file) {
            self::assertInstanceOf(SplFileInfo::class, $file);
            if (str_ends_with($file->getFilename(), $suffix)) {
                $files[] = $folder . substr($file->getPathname(), strlen(self::ROOT . '/' . $folder));
            }
        }
        sort($files);

        return $files;
    }

    /** The class a file holds, by composer.json's autoloading: `src/` is `App\`, `tests/` `App\Tests\`. */
    private static function classOf(string $file): string
    {
        $class = str_starts_with($file, 'tests/')
            ? 'App\\Tests\\' . substr($file, strlen('tests/'))
            : 'App\\' . substr($file, strlen('src/'));

        return str_replace('/', '\\', substr($class, 0, -strlen('.php')));
    }

    private static function shortName(string $class): string
    {
        $separator = strrpos($class, '\\');

        return $separator === false ? $class : substr($class, $separator + 1);
    }

    /** `VisitsOf` as `visits_of`: a feature's file name. */
    private static function snakeCase(string $name): string
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $name));
    }
}
