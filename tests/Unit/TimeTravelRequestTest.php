<?php

use App\Http\Requests\TravelRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;

uses(Tests\TestCase::class, RefreshDatabase::class);

function validateTravelRequest(array $data): \Illuminate\Contracts\Validation\Validator
{
    $request = new TravelRequest();
    return Validator::make($data, $request->rules());
}

test('travel request requires location and travelTo with correct format', function () {
    $validator = validateTravelRequest([
        'location' => 'Roman Colosseum',
        'travelTo' => '0080-05-01 12:00:00',
    ]);

    expect($validator->passes())->toBeTrue();
});

test('travel request fails when fields are missing', function () {
    $validator = validateTravelRequest([]);

    expect($validator->fails())->toBeTrue();
    expect($validator->errors()->has('location'))->toBeTrue();
    expect($validator->errors()->has('travelTo'))->toBeTrue();
});

test('travel request fails with invalid date format', function () {
    $validator = validateTravelRequest([
        'location' => 'Paris',
        'travelTo' => 'May 1, 80 AD', // invalid; must be Y-m-d H:i:s
    ]);

    expect($validator->fails())->toBeTrue();
    expect($validator->errors()->has('travelTo'))->toBeTrue();
});
