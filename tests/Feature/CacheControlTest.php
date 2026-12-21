<?php

use App\Models\User;
use App\Support\FileDownload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

it('sends signed-in pages as private, revalidated with an ETag', function () {
    $user = User::factory()->create();

    $first = $this->actingAs($user)->get('/profile')->assertOk();
    expect($first->headers->get('Cache-Control'))->toContain('private')->toContain('no-cache')->not->toContain('public')
        ->and($first->headers->get('ETag'))->not->toBeEmpty();

});

it('leaves public pages alone', function () {
    expect($this->get('/terms')->assertOk()->headers->get('Cache-Control'))->not->toContain('no-store');
});

it('sends stored files with validators and answers an unchanged file with 304', function () {
    Storage::fake('local');
    Storage::disk('local')->put('x/file.pdf', 'pdf');

    $request = Request::create('/f');
    $first = FileDownload::send($request, 'x/file.pdf', 'file.pdf');
    expect($first->getStatusCode())->toBe(200)
        ->and($first->headers->get('ETag'))->not->toBeEmpty()
        ->and($first->headers->get('Cache-Control'))->toContain('no-cache')->toContain('private');

    $again = Request::create('/f', server: ['HTTP_IF_NONE_MATCH' => $first->headers->get('ETag')]);
    expect(FileDownload::send($again, 'x/file.pdf', 'file.pdf')->getStatusCode())->toBe(304);

    Storage::disk('local')->put('x/file.pdf', 'changed!');
    expect(FileDownload::send($again, 'x/file.pdf', 'file.pdf')->getStatusCode())->toBe(200);
});
