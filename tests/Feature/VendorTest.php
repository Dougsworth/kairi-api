<?php

use App\Models\Lead;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => actingAsClient());

function makeVendor(array $overrides = []): Vendor
{
    return Vendor::create([
        'id' => 'v-test0001',
        'name' => 'Asha Campbell',
        'type' => 'guide',
        'specialty' => 'Waterfall hikes',
        'parish' => 'Portland',
        'bio' => 'Grew up walking these rivers and knows which ones stay quiet.',
        'price_from' => 75,
        'whatsapp' => '+1876 555 0134',
        'verified' => true,
        ...$overrides,
    ]);
}

it('filters the directory by trade and parish', function () {
    makeVendor();
    makeVendor(['id' => 'v-test0002', 'name' => 'Miss P', 'type' => 'food', 'parish' => 'St. Ann']);

    $this->getJson('/v1/vendors')->assertOk()->assertJsonCount(2, 'vendors');
    $this->getJson('/v1/vendors?type=food')->assertOk()->assertJsonCount(1, 'vendors');
    $this->getJson('/v1/vendors?parish=portland')->assertOk()->assertJsonCount(1, 'vendors');
    $this->getJson('/v1/vendors?type=guide&parish=St.%20Ann')->assertOk()->assertJsonCount(0, 'vendors');
});

it('registers a vendor as unverified', function () {
    $this->postJson('/v1/vendors', [
        'name' => 'Zion Rafting',
        'type' => 'transport',
        'specialty' => 'Bamboo rafting',
        'parish' => 'Portland',
        'bio' => 'Poles the Rio Grande the way his father did.',
        'priceFrom' => 65,
    ])
        ->assertCreated()
        ->assertJsonPath('vendor.verified', false)
        ->assertJsonPath('vendor.reviews', 0)
        ->assertJsonPath('vendor.priceFrom', 65);

    expect(Vendor::where('name', 'Zion Rafting')->exists())->toBeTrue();
});

it('rejects an unknown trade', function () {
    $this->postJson('/v1/vendors', [
        'name' => 'Wizard Tours',
        'type' => 'wizard',
        'specialty' => 'Spells',
        'parish' => 'Portland',
        'bio' => 'Does not exist as a vendor category.',
    ])->assertStatus(400)->assertJsonStructure(['error']);
});

it('records an enquiry and returns a whatsapp link', function () {
    $vendor = makeVendor();

    $response = $this->postJson("/v1/vendors/{$vendor->id}/contact", [
        'contact' => 'doug@example.com',
        'name' => 'Doug',
        'message' => 'Free on the 3rd?',
    ])->assertOk()->assertJsonPath('ok', true);

    expect(Lead::count())->toBe(1)
        ->and($response->json('whatsappLink'))->toContain('https://wa.me/18765550134')
        ->and($response->json('whatsappLink'))->toContain('Asha');
});

it('has no whatsapp link when the vendor left no number', function () {
    $vendor = makeVendor(['whatsapp' => null]);

    $this->postJson("/v1/vendors/{$vendor->id}/contact", ['contact' => 'doug@example.com'])
        ->assertOk()
        ->assertJsonPath('whatsappLink', null);
});

it('needs a way to reply', function () {
    $vendor = makeVendor();

    $this->postJson("/v1/vendors/{$vendor->id}/contact", [])
        ->assertStatus(400)
        ->assertJson(['error' => 'Leave a phone number or email so the vendor can reply.']);
});

it('404s when contacting a vendor that does not exist', function () {
    $this->postJson('/v1/vendors/nope/contact', ['contact' => 'doug@example.com'])
        ->assertNotFound()
        ->assertJson(['error' => 'Vendor not found.']);
});
