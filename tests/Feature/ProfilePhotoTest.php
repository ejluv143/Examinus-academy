<?php

use App\Models\Event;
use App\Models\User;
use App\Services\AvatarService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->term = openTerm();
    $this->user = User::factory()->student()->create(['name' => 'Maria Santos']);
});

/** A real PNG of the given size (a gradient, so the crop is visible). */
function pngUpload(int $w = 800, int $h = 400, string $name = 'me.png'): UploadedFile
{
    $im = imagecreatetruecolor($w, $h);
    imagefill($im, 0, 0, imagecolorallocate($im, 30, 90, 200));
    imagefilledrectangle($im, 0, 0, intdiv($w, 2), $h, imagecolorallocate($im, 250, 120, 40));
    $path = tempnam(sys_get_temp_dir(), 'png');
    imagepng($im, $path);

    return new UploadedFile($path, $name, 'image/png', null, true);
}

test('the profile page offers to upload a photo, and shows the initial until then', function () {
    $this->actingAs($this->user)->get('/profile')->assertOk()->assertSee('Upload photo')->assertSee('M', false)->assertDontSee('Remove photo');
});

test('an uploaded picture is cropped to a square, resized and saved as a JPEG', function () {
    $this->actingAs($this->user)->post('/profile/photo', ['photo' => pngUpload(800, 400)])->assertSessionHas('status')->assertSessionHasNoErrors();

    $path = $this->user->fresh()->avatar_path;
    expect($path)->toStartWith('avatars/'.$this->user->id.'-')->and($path)->toEndWith('.jpg');
    Storage::disk('local')->assertExists($path);

    $info = getimagesizefromstring(Storage::disk('local')->get($path));
    expect($info[0])->toBe(256)->and($info[1])->toBe(256)->and($info['mime'])->toBe('image/jpeg');
    expect(Event::where('type', 'user.photo_changed')->count())->toBe(1);

    $this->actingAs($this->user)->get('/profile')->assertSee('Change photo')->assertSee('Remove photo')->assertSee('/avatars/'.$this->user->id, false);
});

test('a new photo replaces and deletes the old one', function () {
    $this->actingAs($this->user)->post('/profile/photo', ['photo' => pngUpload()]);
    $first = $this->user->fresh()->avatar_path;

    $this->actingAs($this->user)->post('/profile/photo', ['photo' => pngUpload(300, 300)]);
    $second = $this->user->fresh()->avatar_path;

    expect($second)->not->toBe($first);
    Storage::disk('local')->assertMissing($first);
    Storage::disk('local')->assertExists($second);
});

test('files that are not pictures are refused, even with a picture name', function () {
    $fake = UploadedFile::fake()->createWithContent('me.png', '<?php echo "hi";');
    $svg = UploadedFile::fake()->createWithContent('me.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100"><script>alert(1)</script></svg>');
    $text = UploadedFile::fake()->createWithContent('me.jpg', 'just words');

    foreach ([$fake, $svg, $text] as $file) {
        $this->actingAs($this->user)->post('/profile/photo', ['photo' => $file])->assertSessionHasErrors('photo');
    }
    expect($this->user->fresh()->avatar_path)->toBeNull();
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

test('pictures that are too small or too big in size are refused with a reason', function () {
    $this->actingAs($this->user)->post('/profile/photo', ['photo' => pngUpload(40, 40)])->assertSessionHasErrors(['photo' => 'That picture is too small. Use one at least 64 x 64 pixels.']);
    $this->actingAs($this->user)->post('/profile/photo', ['photo' => UploadedFile::fake()->create('big.jpg', AvatarService::MAX_KB + 10, 'image/jpeg')])->assertSessionHasErrors('photo');
    $this->actingAs($this->user)->post('/profile/photo', [])->assertSessionHasErrors(['photo' => 'Choose a picture first.']);
});

test('the photo can be removed', function () {
    $this->actingAs($this->user)->post('/profile/photo', ['photo' => pngUpload()]);
    $path = $this->user->fresh()->avatar_path;

    $this->actingAs($this->user)->delete('/profile/photo')->assertSessionHas('status');

    expect($this->user->fresh()->avatar_path)->toBeNull();
    Storage::disk('local')->assertMissing($path);
    expect(Event::where('type', 'user.photo_changed')->count())->toBe(2);
});

test('a sideways phone photo is turned upright using its EXIF orientation', function () {
    $service = app(AvatarService::class);

    // A tiny JPEG whose EXIF says "rotate 90 degrees clockwise to view" (orientation 6).
    $tiff = "II*\x00\x08\x00\x00\x00\x01\x00\x12\x01\x03\x00\x01\x00\x00\x00\x06\x00\x00\x00\x00\x00\x00\x00";
    $exif = "Exif\x00\x00".$tiff;
    $jpeg = "\xFF\xD8\xFF\xE1".pack('n', strlen($exif) + 2).$exif."\xFF\xDA";
    expect($service->exifOrientation($jpeg))->toBe(6)->and($service->exifOrientation("\xFF\xD8\xFF\xDA"))->toBe(1)->and($service->exifOrientation('not a jpeg'))->toBe(1);
});

test('who may look at a photo: yourself, staff and teammates only', function () {
    $team = teamWith($this->term, 3);
    [$a, $b] = [$team->activeMembers()->get()[0]->user, $team->activeMembers()->get()[1]->user];
    $outsider = teamWith($this->term, 3)->activeMembers()->first()->user;
    $adviser = User::factory()->faculty()->create();
    $this->actingAs($a)->post('/profile/photo', ['photo' => pngUpload()]);

    $url = "/avatars/{$a->id}";
    $this->actingAs($a)->get($url)->assertOk()->assertHeader('content-type', 'image/jpeg')->assertHeader('x-content-type-options', 'nosniff');
    $this->actingAs($b)->get($url)->assertOk();
    $this->actingAs($adviser)->get($url)->assertOk();
    $this->actingAs($outsider)->get($url)->assertNotFound();

    auth()->logout();
    $this->get($url)->assertRedirect('/login');
});

test('a person without a photo has nothing to fetch, and the photo is cached by tag', function () {
    $this->actingAs($this->user)->get("/avatars/{$this->user->id}")->assertNotFound();

    $this->actingAs($this->user)->post('/profile/photo', ['photo' => pngUpload()]);
    $etag = $this->actingAs($this->user)->get("/avatars/{$this->user->id}")->assertOk()->headers->get('ETag');
    $this->actingAs($this->user)->get("/avatars/{$this->user->id}", ['If-None-Match' => $etag])->assertStatus(304);
});

test('the top bar shows the photo once there is one, and the initial before', function () {
    $this->actingAs($this->user)->get('/student')->assertDontSee('/avatars/'.$this->user->id, false);
    $this->actingAs($this->user)->post('/profile/photo', ['photo' => pngUpload()]);
    $this->actingAs($this->user)->get('/student')->assertSee('/avatars/'.$this->user->id.'?v=', false);
});
