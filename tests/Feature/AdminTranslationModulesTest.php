<?php

namespace Tests\Feature;

use App\Livewire\Admin\TranslationModules;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTranslationModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_is_redirected_from_admin_translation_modules(): void
    {
        $this->get(route('admin.translation-modules'))
            ->assertRedirect(route('login'));
    }

    public function test_viewer_cannot_access_admin_translation_modules(): void
    {
        $user = User::factory()->create();
        $user->assignRole('viewer');

        $this->actingAs($user)
            ->get(route('admin.translation-modules'))
            ->assertForbidden();
    }

    public function test_admin_can_access_admin_translation_modules(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $this->actingAs($user)
            ->get(route('admin.translation-modules'))
            ->assertOk()
            ->assertSeeLivewire('admin.translation-modules');
    }

    public function test_admin_ai_fill_next_batch_updates_module_locale_file(): void
    {
        $enPath = lang_path('modules/invoices/en.json');
        $dePath = lang_path('modules/invoices/de.json');
        File::ensureDirectoryExists(dirname($enPath));

        $enBackup = File::exists($enPath) ? File::get($enPath) : null;
        $deBackup = File::exists($dePath) ? File::get($dePath) : null;

        try {
            File::put($enPath, json_encode(['_test_ai_key' => 'Hello'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
            File::put($dePath, json_encode(['_test_ai_key' => 'Hello'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");

            config(['services.openai.api_key' => 'sk-test-key']);
            Http::fake([
                'api.openai.com/*' => Http::response([
                    'choices' => [
                        ['message' => ['content' => json_encode(['_test_ai_key' => 'Hallo'], JSON_UNESCAPED_UNICODE)]],
                    ],
                ], 200),
            ]);

            $user = User::factory()->create();
            $user->assignRole('admin');

            Livewire::actingAs($user)
                ->test(TranslationModules::class, ['module' => 'invoices', 'locale' => 'de', 'tab' => 'ai'])
                ->call('aiFillNext')
                ->assertHasNoErrors();

            $rows = json_decode(File::get($dePath), true);
            $this->assertSame('Hallo', $rows['_test_ai_key']);
        } finally {
            if ($enBackup !== null) {
                File::put($enPath, $enBackup);
            } else {
                File::put($enPath, "{}\n");
            }
            if ($deBackup !== null) {
                File::put($dePath, $deBackup);
            } elseif (File::exists($dePath)) {
                File::delete($dePath);
            }
        }
    }

    public function test_admin_ai_translate_missing_fills_absent_keys(): void
    {
        $enPath = lang_path('modules/invoices/en.json');
        $frPath = lang_path('modules/invoices/fr.json');
        File::ensureDirectoryExists(dirname($enPath));

        $enBackup = File::exists($enPath) ? File::get($enPath) : null;
        $frBackup = File::exists($frPath) ? File::get($frPath) : null;

        try {
            File::put($enPath, json_encode(['_test_missing_k' => 'Hello FR'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
            File::put($frPath, "{}\n");

            config(['services.openai.api_key' => 'sk-test-key']);
            Http::fake([
                'api.openai.com/*' => Http::response([
                    'choices' => [
                        ['message' => ['content' => json_encode(['_test_missing_k' => 'Bonjour'], JSON_UNESCAPED_UNICODE)]],
                    ],
                ], 200),
            ]);

            $user = User::factory()->create();
            $user->assignRole('admin');

            Livewire::actingAs($user)
                ->test(TranslationModules::class, ['module' => 'invoices', 'locale' => 'fr', 'tab' => 'ai'])
                ->call('aiTranslateMissing')
                ->assertHasNoErrors();

            $rows = json_decode(File::get($frPath), true);
            $this->assertSame('Bonjour', $rows['_test_missing_k']);
        } finally {
            if ($enBackup !== null) {
                File::put($enPath, $enBackup);
            } else {
                File::put($enPath, "{}\n");
            }
            if ($frBackup !== null) {
                File::put($frPath, $frBackup);
            } elseif (File::exists($frPath)) {
                File::delete($frPath);
            }
        }
    }
}
