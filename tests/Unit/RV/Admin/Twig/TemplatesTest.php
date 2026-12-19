<?php

/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+
*/

namespace RV\Tests\Unit\RV\Admin\Twig;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;
use FilesystemIterator;
use RV\Admin\Twig\EnvironmentFactory;
use Twig\Environment;
use Twig\Error\Error;
use Twig\Loader\FilesystemLoader;

/**
 * Compiles every admin Twig template, the core ones and those of the
 * bundled plugins (plugins_repo), as the admin environment would: a syntax
 * error, an unknown function, filter or test, or a template that includes,
 * extends, embeds or imports one that doesn't exist fails here instead of
 * when someone opens the page.
 *
 * @package    RV_Admin
 * @subpackage TestSuite
 */
#[Group('admin')]
class TemplatesTest extends TestCase
{
    /** Template names in the sources, when given as a literal */
    private const REFERENCE_PATTERNS = [
        '/\{%-?\s*(?:extends|include|embed|import|from)\s+([\'"])([^\'"]+)\1/',
        '/\binclude\(\s*([\'"])([^\'"]+)\1/',
    ];

    private Environment $twig;

    /** @var array<string, string> Template name => path */
    private array $templates = [];

    protected function setUp(): void
    {
        $this->twig = EnvironmentFactory::create();

        /** @var FilesystemLoader $loader */
        $loader = $this->twig->getLoader();
        $this->templates = $this->find(MAX_PATH . EnvironmentFactory::TEMPLATE_DIR, '');

        // The plugins' sources take precedence over installed copies
        foreach (glob(MAX_PATH . '/plugins_repo/*/www/admin/plugins/*/templates', GLOB_ONLYDIR) ?: [] as $dir) {
            $namespace = basename(dirname($dir));
            $loader->prependPath($dir, $namespace);
            $this->templates += $this->find($dir, '@' . $namespace . '/');
        }
    }

    public function testTheTemplatesAreFound(): void
    {
        $this->assertTrue(isset($this->templates['layout/app.html.twig']));
        $this->assertTrue(isset($this->templates['form/form.html.twig']));
        $this->assertTrue(isset($this->templates['@demoUserInterface/demoUI.html.twig']));
        $this->assertTrue(count($this->templates) > 100);
    }

    public function testTemplatesCompile(): void
    {
        foreach ($this->templates as $name => $path) {
            try {
                $this->twig->compileSource($this->twig->getLoader()->getSourceContext($name));
                $this->addToAssertionCount(1);
            } catch (Error $e) {
                $this->fail("{$name}: {$e->getMessage()}");
            }
        }
    }

    public function testReferencedTemplatesExist(): void
    {
        $loader = $this->twig->getLoader();
        foreach ($this->templates as $name => $path) {
            $source = file_get_contents($path);
            foreach (self::REFERENCE_PATTERNS as $pattern) {
                preg_match_all($pattern, $source, $matches);
                foreach ($matches[2] as $reference) {
                    $this->assertTrue($loader->exists($reference), "{$name} refers to {$reference}, which doesn't exist");
                }
            }
        }
    }

    /**
     * @return array<string, string>
     */
    private function find(string $dir, string $prefix): array
    {
        $templates = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if (str_ends_with($file->getFilename(), '.twig')) {
                $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($dir) + 1));
                $templates[$prefix . $relative] = $file->getPathname();
            }
        }
        ksort($templates);

        return $templates;
    }
}
