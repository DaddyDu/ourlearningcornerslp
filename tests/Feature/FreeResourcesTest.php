<?php

use App\Models\FreeResource;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('guests can view published free resources and download or stream files without logging in', function () {
    Storage::fake('local');

    $videoPath = UploadedFile::fake()->create('intro-seminar.mp4', 1024, 'video/mp4')->store('free-resources', 'local');
    $pdfPath = UploadedFile::fake()->create('visual-schedule.pdf', 256, 'application/pdf')->store('free-resources', 'local');

    $seminar = FreeResource::query()->create([
        'type' => FreeResource::TYPE_SEMINAR,
        'title' => 'Understanding Communication Development',
        'description' => 'Introductory video seminar.',
        'file_path' => $videoPath,
        'is_published' => true,
        'sort_order' => 1,
    ]);

    $printable = FreeResource::query()->create([
        'type' => FreeResource::TYPE_PRINTABLE,
        'title' => 'Visual Schedule',
        'description' => 'Support predictability at home.',
        'file_path' => $pdfPath,
        'is_published' => true,
        'sort_order' => 1,
    ]);

    FreeResource::query()->create([
        'type' => FreeResource::TYPE_PROFESSIONAL,
        'title' => 'Licensed Speech-Language Pathologists (SLP)',
        'description' => 'Access the national directory.',
        'external_url' => 'https://pasp.org.ph',
        'button_label' => 'View Directory',
        'is_published' => true,
        'sort_order' => 1,
    ]);

    $draft = FreeResource::query()->create([
        'type' => FreeResource::TYPE_PRINTABLE,
        'title' => 'Unpublished Draft',
        'file_path' => $pdfPath,
        'is_published' => false,
        'sort_order' => 2,
    ]);

    $this->get(route('free-resources.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('FreeResources')
            ->has('seminars', 1)
            ->has('printables', 1)
            ->has('professionals', 1));

    $this->get(route('free-resources.file', $printable))->assertOk();
    $this->get(route('free-resources.file', ['freeResource' => $seminar, 'inline' => 1]))->assertOk();
    $this->get(route('free-resources.file', $draft))->assertNotFound();
});

test('admin can create, update, and delete free resources', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.free-resources.store'), [
            'type' => FreeResource::TYPE_PRINTABLE,
            'title' => 'Hierarchy of Cues',
            'description' => 'Helpful parent handout.',
            'file' => UploadedFile::fake()->create('hierarchy.pdf', 200, 'application/pdf'),
            'is_published' => true,
            'sort_order' => 1,
        ])
        ->assertRedirect();

    $resource = FreeResource::query()->where('title', 'Hierarchy of Cues')->firstOrFail();

    $this->actingAs($admin)
        ->put(route('admin.free-resources.update', $resource), [
            'type' => FreeResource::TYPE_PROFESSIONAL,
            'title' => 'Verify Your Therapist',
            'description' => 'Check PRC registration.',
            'external_url' => 'https://online.prc.gov.ph',
            'button_label' => 'Verify Through PRC',
            'is_published' => true,
            'sort_order' => 2,
        ])
        ->assertRedirect();

    expect($resource->fresh()->type)->toBe(FreeResource::TYPE_PROFESSIONAL)
        ->and($resource->fresh()->button_label)->toBe('Verify Through PRC');

    $this->actingAs($admin)
        ->delete(route('admin.free-resources.destroy', $resource))
        ->assertRedirect();

    expect(FreeResource::query()->find($resource->id))->toBeNull();
});
