<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/profile');

        $response
            ->assertOk()
            ->assertSeeVolt('profile.update-profile-information-form')
            ->assertSeeVolt('profile.update-password-form')
            ->assertSeeVolt('profile.locale-form')
            ->assertSeeVolt('profile.company-switcher')
            ->assertSeeVolt('profile.browser-sessions')
            ->assertSeeVolt('profile.api-tokens')
            ->assertSeeVolt('profile.delete-user-form');
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $component = Volt::test('profile.update-profile-information-form')
            ->set('name', 'Test User')
            ->set('email', 'test@example.com')
            ->call('updateProfileInformation');

        $component
            ->assertHasNoErrors()
            ->assertNoRedirect();

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $component = Volt::test('profile.update-profile-information-form')
            ->set('name', 'Test User')
            ->set('email', $user->email)
            ->call('updateProfileInformation');

        $component
            ->assertHasNoErrors()
            ->assertNoRedirect();

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $component = Volt::test('profile.delete-user-form')
            ->set('password', 'password')
            ->call('deleteUser');

        $component
            ->assertHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $component = Volt::test('profile.delete-user-form')
            ->set('password', 'wrong-password')
            ->call('deleteUser');

        $component
            ->assertHasErrors('password')
            ->assertNoRedirect();

        $this->assertNotNull($user->fresh());
    }

    public function test_locale_can_be_updated(): void
    {
        $user = User::factory()->create(['locale' => 'en']);
        $this->actingAs($user);

        Volt::test('profile.locale-form')
            ->set('locale', 'de')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('locale-saved');

        $this->assertSame('de', $user->fresh()->locale);
    }

    public function test_company_switcher_shows_current_company(): void
    {
        $company = Company::factory()->create(['name' => 'Acme']);
        $user = User::factory()->create(['current_company_id' => $company->id]);
        $user->companies()->attach($company);

        $this->actingAs($user);

        Volt::test('profile.company-switcher')
            ->assertSee('Acme');
    }

    public function test_can_switch_company(): void
    {
        $companyA = Company::factory()->create(['name' => 'Company A']);
        $companyB = Company::factory()->create(['name' => 'Company B']);
        $user = User::factory()->create(['current_company_id' => $companyA->id]);
        $user->companies()->attach([$companyA->id, $companyB->id]);

        $this->actingAs($user);

        Volt::test('profile.company-switcher')
            ->set('current_company_id', $companyB->id)
            ->call('switchCompany')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertSame($companyB->id, $user->fresh()->current_company_id);
    }

    public function test_cannot_switch_to_foreign_company(): void
    {
        $company = Company::factory()->create();
        $foreign = Company::factory()->create();
        $user = User::factory()->create(['current_company_id' => $company->id]);
        $user->companies()->attach($company);

        $this->actingAs($user);

        Volt::test('profile.company-switcher')
            ->set('current_company_id', $foreign->id)
            ->call('switchCompany')
            ->assertHasErrors('current_company_id');
    }

    public function test_browser_sessions_are_listed(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get('/profile');
        $response->assertOk()->assertSeeVolt('profile.browser-sessions');
    }

    public function test_api_token_can_be_created(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $component = Volt::test('profile.api-tokens')
            ->set('token_name', 'Test Token')
            ->call('createToken');

        $component->assertHasNoErrors()->assertDispatched('token-created');
        $this->assertNotEmpty($component->get('plain_text_token'));
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'Test Token',
        ]);
    }

    public function test_api_token_can_be_revoked(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $token = $user->createToken('Temp');

        Volt::test('profile.api-tokens')
            ->call('confirmDeleteToken', $token->accessToken->id)
            ->call('deleteToken')
            ->assertDispatched('token-deleted');

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token->accessToken->id,
        ]);
    }
}
