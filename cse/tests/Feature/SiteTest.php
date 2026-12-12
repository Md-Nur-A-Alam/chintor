<?php

use Cse\Models\Job;
use Cse\Models\University;

it('shows the dashboard with open jobs counted', function () {
    University::factory()->create(['acronym' => 'XYZU']);
    Job::factory()->create(['deadline' => today()->addDays(5), 'university' => 'XYZ University']);
    Job::factory()->create(['deadline' => today()->subDays(3)]);

    $this->get('/cse')
        ->assertOk()
        ->assertSee('noindex, nofollow', false)
        ->assertSee('XYZ University')
        ->assertViewHas('stats', fn (array $stats): bool => $stats['open_jobs'] === 1 && $stats['universities'] === 1);
});

it('counts a hiring range like Oct–Dec as three months', function () {
    expect(University::monthsIn('Oct–Dec (for Spring intake)'))->toBe([10, 11, 12])
        ->and(University::monthsIn('Nov–Feb'))->toBe([11, 12, 1, 2])
        ->and(University::monthsIn('Ask the registrar'))->toBe([]);
});

it('filters universities by tier and search', function () {
    University::factory()->create(['acronym' => 'AAA', 'name' => 'Alpha University', 'tier' => 1]);
    University::factory()->create(['acronym' => 'BBB', 'name' => 'Beta University', 'tier' => 3]);
    University::factory()->create(['acronym' => 'CCC', 'name' => 'Gamma University', 'tier' => 1, 'has_cse' => false]);

    $this->get('/cse/universities?tier=1')
        ->assertOk()
        ->assertSee('Alpha University')
        ->assertDontSee('Beta University')
        ->assertDontSee('Gamma University');

    $this->get('/cse/universities?all=1&q=gamma')
        ->assertOk()
        ->assertSee('Gamma University')
        ->assertDontSee('Alpha University');
});

it('lists jobs without showing the private application status', function () {
    Job::factory()->create(['title' => 'Lecturer in CSE', 'application_status' => 'Applied by email']);

    $this->get('/cse/jobs')
        ->assertOk()
        ->assertSee('Lecturer in CSE')
        ->assertDontSee('Applied by email');
});

it('returns not found for masters when no programme is imported', function () {
    $this->get('/cse/masters')->assertNotFound();
});

it('switches the language and stays on the CSE site', function () {
    $this->from('https://example.com/elsewhere')
        ->get('/cse/language/bn')
        ->assertRedirect(route('cse.dashboard'))
        ->assertSessionHas('cse.locale', 'bn');

    $this->get('/cse')->assertSee(__('cse::ui.nav.dashboard', [], 'bn'));
});

it('rejects an unknown language', function () {
    $this->get('/cse/language/fr')->assertNotFound();
});

it('shows its own not-found page, not Chintor\'s', function () {
    $this->get('/cse/no-such-page')
        ->assertNotFound()
        ->assertSee(__('cse::ui.errors.not_found.title'))
        ->assertSee('noindex, nofollow', false);
});
