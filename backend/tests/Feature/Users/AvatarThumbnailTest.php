<?php

use App\Models\Attachment;
use App\Models\User;
use App\Services\AvatarThumbnail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

/** The decoded GD image of a `data:` URI. */
function avatarImageFromDataUri(string $dataUri): GdImage
{
    return imagecreatefromstring(base64_decode(substr($dataUri, strpos($dataUri, ',') + 1)));
}

/** A large noisy PNG: a photo-like image that compresses badly. */
function noisyAvatarPng(int $side = 800): string
{
    $image = imagecreatetruecolor($side, $side);

    for ($y = 0; $y < $side; $y += 4) {
        for ($x = 0; $x < $side; $x += 4) {
            imagefilledrectangle($image, $x, $y, $x + 3, $y + 3, imagecolorallocate($image, random_int(0, 255), random_int(0, 255), random_int(0, 255)));
        }
    }

    ob_start();
    imagepng($image);

    return (string) ob_get_clean();
}

it('stores a 48 px WebP thumbnail of a few KB on upload and keeps the original for the profile', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);
    $original = noisyAvatarPng();

    $response = $this->postJson('/api/auth/me/avatar', [
        'avatar' => UploadedFile::fake()->createWithContent('me.png', $original),
    ])->assertOk();

    // The profile (UserResource) keeps the original photo.
    expect($response->json('data.avatar_url'))->toBe('data:image/png;base64,'.base64_encode($original));

    $thumbnail = $user->fresh()->avatar->metadata[AvatarThumbnail::METADATA_KEY];
    $image = avatarImageFromDataUri($thumbnail);

    expect($thumbnail)->toStartWith('data:image/webp;base64,')
        ->and(imagesx($image))->toBe(48)
        ->and(imagesy($image))->toBe(48)
        ->and(strlen($thumbnail))->toBeLessThan(4096)
        ->and(strlen($original))->toBeGreaterThan(100_000);
});

it('embeds the thumbnail, not the original, where a list shows the person', function () {
    $actor = User::factory()->create();
    Sanctum::actingAs($actor);
    $this->postJson('/api/auth/me/avatar', [
        'avatar' => UploadedFile::fake()->createWithContent('me.png', noisyAvatarPng()),
    ])->assertOk();

    $user = $actor->fresh();

    expect($user->avatarDataUri())->toBe($user->avatar->metadata[AvatarThumbnail::METADATA_KEY])
        ->and($user->originalAvatarDataUri())->toStartWith('data:image/png;base64,');
});

it('falls back to the original for an avatar without a thumbnail', function () {
    $user = User::factory()->create();
    $user->attach(UploadedFile::fake()->image('legacy.png', 64, 64), User::AVATAR_COLLECTION);

    expect($user->fresh()->avatarDataUri())->toStartWith('data:image/png;base64,');
});

it('stands a sideways phone JPEG upright before cropping', function () {
    // 40x20, left half red and right half blue, stored with EXIF orientation 6
    // (shown rotated 90 degrees clockwise): upright, red is on top and blue below.
    $image = imagecreatetruecolor(40, 20);
    imagefilledrectangle($image, 0, 0, 19, 19, imagecolorallocate($image, 255, 0, 0));
    imagefilledrectangle($image, 20, 0, 39, 19, imagecolorallocate($image, 0, 0, 255));
    ob_start();
    imagejpeg($image, null, 95);
    $jpeg = (string) ob_get_clean();

    $tiff = "MM\x00\x2A\x00\x00\x00\x08\x00\x01\x01\x12\x00\x03\x00\x00\x00\x01\x00\x06\x00\x00\x00\x00\x00\x00";
    $app1 = "\xFF\xE1".pack('n', strlen($tiff) + 8)."Exif\x00\x00".$tiff;
    $withExif = substr($jpeg, 0, 2).$app1.substr($jpeg, 2);

    $thumbnail = avatarImageFromDataUri(app(AvatarThumbnail::class)->fromBytes($withExif));
    $top = imagecolorsforindex($thumbnail, imagecolorat($thumbnail, 4, 4));
    $bottom = imagecolorsforindex($thumbnail, imagecolorat($thumbnail, 4, 43));

    expect($top['red'])->toBeGreaterThan($top['blue'])
        ->and($bottom['blue'])->toBeGreaterThan($bottom['red']);
});

it('avatars:thumbnails aligns the avatars uploaded before the thumbnails, once', function () {
    $user = User::factory()->create();
    $user->attach(UploadedFile::fake()->image('old.png', 300, 300), User::AVATAR_COLLECTION);
    $broken = User::factory()->create();
    Storage::disk('local')->put('attachments/broken.png', 'not-an-image');
    $broken->attachments()->forceCreate([
        'collection' => User::AVATAR_COLLECTION, 'disk' => 'local', 'path' => 'attachments/broken.png',
        'original_name' => 'broken.png', 'mime_type' => 'image/png', 'extension' => 'png', 'size' => 12,
    ]);

    $this->artisan('avatars:thumbnails')
        ->expectsOutputToContain('Thumbnails generated: 1, already present: 0, failed: 1.')
        ->assertSuccessful();

    expect($user->fresh()->avatarDataUri())->toStartWith('data:image/webp;base64,')
        ->and($broken->fresh()->avatarDataUri())->toBe('data:image/png;base64,'.base64_encode('not-an-image'));

    $this->artisan('avatars:thumbnails')
        ->expectsOutputToContain('Thumbnails generated: 0, already present: 1, failed: 1.')
        ->assertSuccessful();
});

it('avatars:thumbnails --force regenerates an existing thumbnail and leaves other attachments alone', function () {
    $user = User::factory()->create();
    $avatar = $user->attach(UploadedFile::fake()->image('old.png', 300, 300), User::AVATAR_COLLECTION);
    $avatar->forceFill(['metadata' => [AvatarThumbnail::METADATA_KEY => 'data:image/webp;base64,stale']])->save();
    $document = $user->attach(UploadedFile::fake()->image('doc.png', 300, 300), Attachment::DOCUMENTS_COLLECTION);

    $this->artisan('avatars:thumbnails --force')
        ->expectsOutputToContain('Thumbnails generated: 1, already present: 0, failed: 0.')
        ->assertSuccessful();

    expect($avatar->fresh()->metadata[AvatarThumbnail::METADATA_KEY])->not->toBe('data:image/webp;base64,stale')
        ->and($document->fresh()->metadata)->toBeNull();
});
