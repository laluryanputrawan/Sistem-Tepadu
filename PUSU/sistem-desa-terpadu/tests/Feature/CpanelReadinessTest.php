<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class CpanelReadinessTest extends TestCase
{
    public function test_storage_fallback_route_serves_public_file_and_blocks_traversal(): void
    {
        $dir = storage_path('app/public/cpanel_probe');
        $filePath = $dir.'/hello.txt';

        File::ensureDirectoryExists($dir);
        File::put($filePath, 'cpanel-storage-ok');

        try {
            $response = $this->get('/storage/cpanel_probe/hello.txt');
            $response->assertOk();
            $this->assertSame('cpanel-storage-ok', file_get_contents($response->baseResponse->getFile()->getPathname()));

            $this->get('/storage/cpanel_probe/tidak-ada.txt')->assertNotFound();
            $this->get('/storage/cpanel_probe/..%2F..%2F.env')->assertNotFound();
            $this->get('/storage/..%2F..%2F.env')->assertNotFound();
        } finally {
            File::deleteDirectory($dir);
        }
    }

    public function test_cpanel_deployment_files_and_htaccess_rules_are_valid(): void
    {
        $this->assertFileExists(base_path('.htaccess'));
        $this->assertFileExists(base_path('.env.cpanel.example'));
        $this->assertFileExists(base_path('DEPLOY_CPANEL.md'));
        $this->assertFileExists(public_path('.htaccess'));
        $this->assertFileExists(public_path('index.php'));
        $this->assertFalse(is_link(public_path('storage')), 'public/storage tidak boleh berupa symlink absolut lokal.');

        $rootHtaccess = File::get(base_path('.htaccess'));
        $this->assertStringContainsString('RewriteRule ^$ public/index.php [L]', $rootHtaccess);
        $this->assertStringNotContainsString('<FilesMatch', $rootHtaccess);
        $this->assertStringNotContainsString('Options -Indexes', $rootHtaccess);
    }
}
