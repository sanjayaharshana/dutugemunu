<?php

use App\Models\StudentIntakeResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));

    StudentIntakeResult::create(['year' => 2025, 'child_name' => 'Amal', 'marks' => 70]);
    StudentIntakeResult::create(['year' => 2026, 'child_name' => 'Nimali', 'marks' => 80]);
    StudentIntakeResult::create(['year' => 2026, 'child_name' => 'Kasun', 'marks' => 90]);
});

test('the intake page lists one sheet per year, newest first', function () {
    $sheets = $this->get(route('admin.student-intake.index'))
        ->assertOk()
        ->assertSee(route('admin.student-intake.index', ['year' => 2025]))
        ->assertSee(route('admin.student-intake.create', ['year' => 2027]))
        ->assertDontSee('Nimali')
        ->viewData('sheets');

    expect($sheets->pluck('students', 'year')->all())->toBe([2026 => 2, 2025 => 1]);
});

test('opening a year shows only its results, highest marks first', function () {
    $this->get(route('admin.student-intake.index', ['year' => 2026]))
        ->assertOk()
        ->assertSeeInOrder(['All years', 'Kasun', 'Nimali'])
        ->assertDontSee('Amal');
});

test('adding a result for a new year starts its sheet and opens it', function () {
    $this->post(route('admin.student-intake.store'), ['year' => 2027, 'child_name' => 'Sunil', 'marks' => 65])
        ->assertRedirect(route('admin.student-intake.index', ['year' => 2027]));

    $this->get(route('admin.student-intake.index'))->assertSee('2027');
});

test('the list works before any results are added', function () {
    StudentIntakeResult::query()->delete();

    $this->get(route('admin.student-intake.index'))->assertOk()->assertSee('No results yet');
});
