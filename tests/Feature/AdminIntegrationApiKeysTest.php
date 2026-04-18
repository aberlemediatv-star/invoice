<?php

namespace Tests\Feature;

use App\Livewire\Admin\IntegrationApiKeys;
use App\Models\IntegrationSetting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AdminIntegrationApiKeysTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_is_redirected_from_admin_api_keys(): void
    {
        $this->get(route('admin.integration-api-keys'))
            ->assertRedirect(route('login'));
    }

    public function test_viewer_cannot_access_admin_api_keys(): void
    {
        $user = User::factory()->create();
        $user->assignRole('viewer');

        $this->actingAs($user)
            ->get(route('admin.integration-api-keys'))
            ->assertForbidden();
    }

    public function test_admin_can_access_admin_api_keys(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $this->actingAs($user)
            ->get(route('admin.integration-api-keys'))
            ->assertOk()
            ->assertSeeLivewire('admin.integration-api-keys');
    }

    public function test_super_admin_can_access_admin_api_keys(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $this->actingAs($user)
            ->get(route('admin.integration-api-keys'))
            ->assertOk();
    }

    public function test_admin_can_save_integration_setting_and_audit_log_is_written(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $dropboxKey = 'cloud_import.client_ids.dropbox';

        $component = Livewire::actingAs($user)
            ->test(IntegrationApiKeys::class);

        $rows = $component->get('rows');
        $index = collect($rows)->search(fn (array $r): bool => $r['key'] === $dropboxKey);
        $this->assertNotFalse($index, 'Expected Dropbox client ID field in integration admin registry.');

        $component
            ->set('rows.'.$index.'.value', 'test-dropbox-client-id')
            ->call('save')
            ->assertHasNoErrors();

        $row = IntegrationSetting::query()->where('config_key', $dropboxKey)->first();
        $this->assertNotNull($row);
        $this->assertSame('test-dropbox-client-id', $row->value);

        $this->assertTrue(
            Activity::query()
                ->where('description', 'integration_settings_saved')
                ->where('causer_id', $user->id)
                ->exists()
        );
    }
}
