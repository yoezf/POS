<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\User;
use App\Support\Backup;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The download page and file handling. Making a real dump is checked against MySQL by hand (tests run on in-memory SQLite). */
class BackupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['pos.backup.path' => sys_get_temp_dir() . '/pos-backup-test-' . getmypid()]); // never the real folder
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob(Backup::dir() . '/*'));
        rmdir(Backup::dir());
        parent::tearDown();
    }

    public function test_owner_lists_and_downloads_only_backup_files(): void
    {
        (new RolesSeeder())->run();
        $outlet = Outlet::create(['name' => 'A']);
        $owner = User::factory()->create(['outlet_id' => null]);
        $owner->assignRole('Pemilik');
        file_put_contents(Backup::dir() . '/backup-20000101-020000.sql.gz', gzencode('-- test'));

        $this->actingAs($owner)->get(route('backups.index'))->assertOk()->assertSee('01/01/2000 02:00');
        $this->get(route('backups.download', 'backup-20000101-020000.sql.gz'))->assertOk()->assertDownload('backup-20000101-020000.sql.gz');
        $this->get('/cadangan/..%2F..%2F.env')->assertNotFound();
        $this->get(route('backups.download', 'laravel.log'))->assertNotFound();

        $kasir = User::factory()->create(['outlet_id' => $outlet->id]);
        $kasir->assignRole('Kasir');
        $this->actingAs($kasir)->get(route('backups.download', 'backup-20000101-020000.sql.gz'))->assertForbidden();
    }

    public function test_keeps_only_the_newest(): void
    {
        foreach (range(1, 5) as $d) {
            file_put_contents(Backup::dir() . "/backup-2000010{$d}-020000.sql.gz", 'x');
        }
        Backup::prune(2);
        $this->assertSame(['backup-20000105-020000.sql.gz', 'backup-20000104-020000.sql.gz'], array_column(Backup::list(), 'name'));
    }
}
