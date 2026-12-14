<?php

use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('application remains accessible before january 15 2027 without a license code', function () {
    config()->set('app.license_code', null);
    Carbon::setTestNow(Carbon::parse('2027-01-15 23:59:59', 'Asia/Manila'));

    $this->get(route('home'))->assertOk();

    Carbon::setTestNow();
});

test('application expires after january 15 2027 when license code is missing or invalid', function () {
    config()->set('app.license_code', null);
    Carbon::setTestNow(Carbon::parse('2027-01-16 00:00:00', 'Asia/Manila'));

    $this->get(route('home'))
        ->assertStatus(503)
        ->assertInertia(fn (Assert $page) => $page
            ->component('LicenseExpired')
            ->where('expiresAtLabel', 'January 15, 2027')
        );

    config()->set('app.license_code', 'INVALID-CODE');

    $this->get(route('home'))
        ->assertStatus(503)
        ->assertInertia(fn (Assert $page) => $page->component('LicenseExpired'));

    Carbon::setTestNow();
});

test('application remains accessible after january 15 2027 when valid developer license code is configured', function () {
    config()->set('app.license_code', 'OLC-DEV-2027-9F4A-8C2E-7B1D');
    Carbon::setTestNow(Carbon::parse('2027-02-01 12:00:00', 'Asia/Manila'));

    $this->get(route('home'))->assertOk();

    Carbon::setTestNow();
});
