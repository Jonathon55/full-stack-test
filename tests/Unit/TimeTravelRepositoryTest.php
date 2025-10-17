<?php

use App\Models\User;
use App\Repositories\TimeTravelRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->repo = new TimeTravelRepository();
});

/**
 * Ensures initial travel sets location and timestamps.
 */
test('travel initializes location and timestamps', function () {
    Carbon::setTestNow('2024-01-01 00:00:00');

    $user = User::factory()->create();

    $travelTo = Carbon::parse('1920-06-15 12:00:00');
    $this->repo->travel('Paris', $travelTo, $user->refresh());

    $user->refresh();

    expect($user->location)->toBe('Paris');
    expect($user->traveled_to_date->toDateTimeString())->toBe('1920-06-15 12:00:00');
    expect($user->traveled_at_date->toDateTimeString())->toBe('2024-01-01 00:00:00');
});

/**
 * Forward moves agent time by elapsed real time + 1 week.
 */
test('forward moves one week in agent time plus real elapsed', function () {
    // Start reference
    Carbon::setTestNow('2024-01-01 00:00:00');

    $user = User::factory()->create([
        'location' => 'Paris',
        'traveled_to_date' => Carbon::parse('1920-06-15 12:00:00'),
        'traveled_at_date' => Carbon::parse('2024-01-01 00:00:00'),
    ]);

    // Two hours pass in real time
    Carbon::setTestNow('2024-01-01 02:00:00');

    $this->repo->forward($user->refresh());
    $user->refresh();

    // Agent "now" was 1920-06-15 14:00:00; + 1 week -> 1920-06-22 14:00:00
    $expected = Carbon::parse('1920-06-22 14:00:00');

    expect($user->location)->toBe('Paris');
    expect($user->traveled_to_date->toDateTimeString())->toBe($expected->toDateTimeString());
    expect($user->traveled_at_date->toDateTimeString())->toBe('2024-01-01 02:00:00');
});

/**
 * Back moves agent time by elapsed real time - 1 week.
 */
test('back moves one week into the past in agent time minus real elapsed', function () {
    Carbon::setTestNow('2024-01-01 00:00:00');

    $user = User::factory()->create([
        'location' => 'Tokyo',
        'traveled_to_date' => Carbon::parse('2001-09-01 08:00:00'),
        'traveled_at_date' => Carbon::parse('2024-01-01 00:00:00'),
    ]);

    // Two days pass in real time
    Carbon::setTestNow('2024-01-03 00:00:00');

    $this->repo->back($user->refresh());
    $user->refresh();

    // Agent "now" 2001-09-03 08:00:00; - 1 week -> 2001-08-27 08:00:00
    $expected = Carbon::parse('2001-08-27 08:00:00');

    expect($user->location)->toBe('Tokyo');
    expect($user->traveled_to_date->toDateTimeString())->toBe($expected->toDateTimeString());
    expect($user->traveled_at_date->toDateTimeString())->toBe('2024-01-03 00:00:00');
});

/**
 * Return resets to present and clears location.
 */
test('return resets to present and clears location', function () {
    Carbon::setTestNow('2024-06-10 10:00:00');

    $user = User::factory()->create([
        'location' => 'Rome',
        'traveled_to_date' => Carbon::parse('1800-01-01 00:00:00'),
        'traveled_at_date' => Carbon::parse('2023-12-31 00:00:00'),
    ]);

    $this->repo->return($user->refresh());
    $user->refresh();

    expect($user->location)->toBeNull();
    expect($user->traveled_to_date->toDateTimeString())->toBe('2024-06-10 10:00:00');
    expect($user->traveled_at_date->toDateTimeString())->toBe('2024-06-10 10:00:00');
});

/**
 * Guards: cannot forward/back if never traveled (timestamps null).
 */
test('forward throws if timestamps are uninitialized', function () {
    $user = User::factory()->create(); // traveled_* null

    $this->repo->forward($user);
})->throws(\InvalidArgumentException::class, 'Cannot move forward/back before traveling');

test('back throws if timestamps are uninitialized', function () {
    $user = User::factory()->create(); // traveled_* null

    $this->repo->back($user);
})->throws(\InvalidArgumentException::class, 'Cannot move forward/back before traveling');

/**
 * Forward/back sequences are cumulative and use the new traveled_at_date baseline.
 */
test('multiple forward/back operations are cumulative', function () {
    Carbon::setTestNow('2024-01-01 00:00:00');
    $user = User::factory()->create([
        'location' => 'NYC',
        'traveled_to_date' => Carbon::parse('2000-01-01 00:00:00'),
        'traveled_at_date' => Carbon::parse('2024-01-01 00:00:00'),
    ]);

    // +1h real time -> forward
    Carbon::setTestNow('2024-01-01 01:00:00');
    $this->repo->forward($user->refresh());
    $user->refresh();
    // Expected: 2000-01-01 00:00:00 + 1h + 1w = 2000-01-08 01:00:00
    expect($user->traveled_to_date->toDateTimeString())->toBe('2000-01-08 01:00:00');
    expect($user->traveled_at_date->toDateTimeString())->toBe('2024-01-01 01:00:00');

    // +30m real time -> forward
    Carbon::setTestNow('2024-01-01 01:30:00');
    $this->repo->forward($user->refresh());
    $user->refresh();
    // Expected: 2000-01-08 01:00:00 + 30m + 1w = 2000-01-15 01:30:00
    expect($user->traveled_to_date->toDateTimeString())->toBe('2000-01-15 01:30:00');
    expect($user->traveled_at_date->toDateTimeString())->toBe('2024-01-01 01:30:00');

    // +30m real time -> back
    Carbon::setTestNow('2024-01-01 02:00:00');
    $this->repo->back($user->refresh());
    $user->refresh();
    // Expected: 2000-01-15 01:30:00 + 30m - 1w = 2000-01-08 02:00:00
    expect($user->traveled_to_date->toDateTimeString())->toBe('2000-01-08 02:00:00');
    expect($user->traveled_at_date->toDateTimeString())->toBe('2024-01-01 02:00:00');
});
