<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
});

test('the settings page has a tab for every group of settings, all in one form', function () {
    $response = $this->get(route('admin.settings.edit'))->assertOk()->assertDontSee('needs fixing');

    foreach (['general', 'contact', 'social', 'stats', 'message', 'donations'] as $tab) {
        $response->assertSee('data-tab="'.$tab.'"', false)->assertSee('data-tab-panel="'.$tab.'"', false);
    }

    expect(substr_count($response->getContent(), 'Save all settings'))->toBe(1);
});

test('saving keeps the settings of every tab', function () {
    $this->put(route('admin.settings.update'), [
        'general' => ['name' => 'Old Students'],
        'contact' => ['phone' => '055 222 3333'],
        'donations' => ['bank_name' => 'Test Bank'],
    ])->assertSessionHasNoErrors();

    expect(Setting::group('general')['name'])->toBe('Old Students')
        ->and(Setting::group('contact')['phone'])->toBe('055 222 3333')
        ->and(Setting::group('donations')['bank_name'])->toBe('Test Bank');
});

test('only the tab with a mistake is marked', function () {
    $response = $this->from(route('admin.settings.edit'))->followingRedirects()->put(route('admin.settings.update'), [
        'general' => ['name' => 'Old Students'],
        'contact' => ['email' => 'not-an-email'],
    ])->assertOk();

    expect(substr_count($response->getContent(), 'needs fixing'))->toBe(1)
        ->and($response->getContent())->toMatch('/data-tab="contact" class="has-error"/');
});
