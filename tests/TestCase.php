<?php

declare(strict_types=1);

namespace Sunrice\Starters\Tests;

use Illuminate\Filesystem\Filesystem;
use Orchestra\Testbench\TestCase as Testbench;
use Spatie\Honeypot\HoneypotServiceProvider;
use Spatie\ResponseCache\ResponseCacheServiceProvider;
use Sunrice\Admin\AdminServiceProvider;
use Sunrice\Cms\CmsServiceProvider;
use Sunrice\StarterKit\StarterKitServiceProvider;
use Sunrice\Starters\RealEstate\RealEstateServiceProvider;
use Sunrice\Starters\Tests\Fixtures\PanelProvider;
use Sunrice\Starters\Tests\Fixtures\User;

use function Orchestra\Testbench\default_migration_path;
use function Orchestra\Testbench\default_skeleton_path;
use function Orchestra\Testbench\load_migration_paths;

/** A Laravel app with the panel, the CMS, the starter kit and every starter of this repository. */
abstract class TestCase extends Testbench
{
    /** Each starter's service provider. */
    public const STARTERS = [RealEstateServiceProvider::class];

    private static ?string $workerBasePath = null;

    public static function applicationBasePath(): string
    {
        if (self::$workerBasePath !== null && is_dir(self::$workerBasePath)) {
            return self::$workerBasePath;
        }

        $token = $_SERVER['TEST_TOKEN'] ?? $_ENV['TEST_TOKEN'] ?? getenv('TEST_TOKEN');
        $suffix = (is_string($token) && $token !== '' ? 't'.$token.'-' : '').'p'.getmypid();
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'sunrice-starters-testbench-'.$suffix;

        $skeleton = default_skeleton_path();
        $files = new Filesystem;
        if (is_dir($path)) {
            $files->deleteDirectory($path);
        }
        $files->ensureDirectoryExists($path);

        foreach (scandir($skeleton) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..' || $entry === 'vendor') {
                continue;
            }

            $source = $skeleton.DIRECTORY_SEPARATOR.$entry;
            $target = $path.DIRECTORY_SEPARATOR.$entry;
            if (is_dir($source)) {
                $files->copyDirectory($source, $target);
            } else {
                $files->copy($source, $target);
            }
        }

        symlink(dirname(__DIR__).DIRECTORY_SEPARATOR.'vendor', $path.DIRECTORY_SEPARATOR.'vendor');

        register_shutdown_function(static function () use ($path): void {
            (new Filesystem)->deleteDirectory($path);
        });

        return self::$workerBasePath = $path;
    }

    protected function getPackageProviders($app): array
    {
        return [
            AdminServiceProvider::class, CmsServiceProvider::class, HoneypotServiceProvider::class, ResponseCacheServiceProvider::class,
            StarterKitServiceProvider::class, ...self::STARTERS, PanelProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('honeypot.enabled', false);
        load_migration_paths($app, default_migration_path());
    }
}
