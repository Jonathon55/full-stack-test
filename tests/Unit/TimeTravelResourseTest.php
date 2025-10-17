<?php

use App\Http\Resources\TimeTravelResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(Tests\TestCase::class, RefreshDatabase::class);

/**
 * Asserts TimeTravelResource returns expected keys and computes agentPerspectiveTimestamp correctly,
 * without mutating the "datetime" value already placed in the array.
 */
test('resource shape and agent perspective timestamp are correct', function () {
    Carbon::setTestNow('2024-01-01 02:30:00');

    $user = User::factory()->create([
        'name' => 'Alice',
        'email' => 'alice@example.com',
        'location' => 'Paris',
        'traveled_to_date' => Carbon::parse('1920-06-15 12:00:00'),
        'traveled_at_date' => Carbon::parse('2024-01-01 00:00:00'),
    ]);

    $resource = new TimeTravelResource($user->refresh());
    $array = $resource->toArray(request());

    // Basic shape
    expect($array)->toHaveKeys(['user', 'location', 'datetime', 'traveledAt', 'agentPerspectiveTimestamp']);
    expect($array['user'])->toMatchArray([
        'id' => $user->id,
        'name' => 'Alice',
        'email' => 'alice@example.com',
    ]);

    // "datetime" is the stored traveled_to_date, not the computed agent time
    expect($array['datetime'])->toBe('1920-06-15 12:00:00');

    // Agent perspective = traveled_to_date + elapsed real time since traveled_at_date
    // Elapsed real time = 2h30m => 1920-06-15 14:30:00 expected
    $computed = Carbon::parse('1920-06-15 12:00:00')->addHours(2)->addMinutes(30);

    // Resource returns a Carbon instance (not stringified in resource), assert equivalence
    // If your serializer stringifies, parse it back and compare.
    $ap = $array['agentPerspectiveTimestamp'];
    $apAsCarbon = $ap instanceof Carbon ? $ap : Carbon::parse($ap);

    expect($apAsCarbon->toDateTimeString())->toBe($computed->toDateTimeString());
});
