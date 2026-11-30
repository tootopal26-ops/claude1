<?php

namespace Tests\Feature\Profile;

use App\Models\StorageAsset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvatarUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_a_player_can_upload_a_profile_picture(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/profile/avatar', ['avatar' => UploadedFile::fake()->image('me.jpg', 800, 800)]);

        $response->assertOk();
        $avatarUrl = $response->json('data.avatar_url');
        $this->assertNotNull($avatarUrl);

        $user->refresh();
        $this->assertNotNull($user->avatar_asset_id);

        $asset = StorageAsset::findOrFail($user->avatar_asset_id);
        $this->assertSame('avatars', $asset->bucket);
        $this->assertSame('public', $asset->disk);
        $this->assertSame('image/webp', $asset->mime_type);
        Storage::disk('public')->assertExists($asset->path);

        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($asset->path));
        $this->assertSame(512, $width);
        $this->assertSame(512, $height);
        $this->assertLessThanOrEqual(1_000_000, $asset->size_bytes);
    }

    public function test_an_oversized_image_is_compressed_to_the_fixed_square_size_and_stays_under_1mb(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/profile/avatar', ['avatar' => UploadedFile::fake()->image('big.png', 3000, 4000)]);

        $response->assertOk();
        $asset = StorageAsset::findOrFail($user->refresh()->avatar_asset_id);

        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($asset->path));
        $this->assertSame(512, $width);
        $this->assertSame(512, $height);
        $this->assertLessThanOrEqual(1_000_000, $asset->size_bytes);
    }

    public function test_jpg_png_and_webp_are_all_accepted(): void
    {
        foreach (['photo.jpg', 'photo.png', 'photo.webp'] as $name) {
            $user = User::factory()->create();

            $this->actingAs($user, 'sanctum')
                ->postJson('/api/v1/profile/avatar', ['avatar' => UploadedFile::fake()->image($name, 600, 600)])
                ->assertOk();

            $this->assertNotNull($user->refresh()->avatar_asset_id, "Failed for {$name}");
        }
    }

    public function test_replacing_an_existing_avatar_deletes_the_old_stored_file(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/profile/avatar', ['avatar' => UploadedFile::fake()->image('first.jpg', 600, 600)])
            ->assertOk();

        $firstAsset = StorageAsset::findOrFail($user->refresh()->avatar_asset_id);
        $firstPath = $firstAsset->path;

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/profile/avatar', ['avatar' => UploadedFile::fake()->image('second.jpg', 600, 600)])
            ->assertOk();

        $user->refresh();
        $this->assertNotSame($firstAsset->id, $user->avatar_asset_id);
        $this->assertDatabaseMissing('storage_assets', ['id' => $firstAsset->id]);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists(StorageAsset::findOrFail($user->avatar_asset_id)->path);
    }

    public function test_a_non_image_file_is_rejected(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/profile/avatar', ['avatar' => UploadedFile::fake()->create('not-a-photo.txt', 50, 'text/plain')]);

        $response->assertStatus(422)->assertJsonValidationErrors('avatar');
        $this->assertNull($user->refresh()->avatar_asset_id);
    }

    public function test_a_raw_upload_over_10mb_is_rejected_before_processing(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/profile/avatar', ['avatar' => UploadedFile::fake()->create('huge.jpg', 10241, 'image/jpeg')]);

        $response->assertStatus(422)->assertJsonValidationErrors('avatar');
        $this->assertNull($user->refresh()->avatar_asset_id);
    }

    public function test_uploading_without_a_file_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/profile/avatar', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('avatar');
    }

    public function test_the_new_avatar_persists_and_is_returned_by_auth_me(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/profile/avatar', ['avatar' => UploadedFile::fake()->image('me.jpg', 600, 600)])
            ->assertOk();

        // A fresh request (same token), simulating the app reopening — the stored
        // avatar_asset_id, not any in-memory state, is what answers this.
        $response = $this->actingAs($user->fresh(), 'sanctum')->getJson('/api/v1/auth/me');

        $response->assertOk();
        $this->assertNotNull($response->json('data.avatar_url'));
    }

    public function test_a_player_can_remove_their_avatar_back_to_the_default(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/profile/avatar', ['avatar' => UploadedFile::fake()->image('me.jpg', 600, 600)])
            ->assertOk();

        $asset = StorageAsset::findOrFail($user->refresh()->avatar_asset_id);

        $response = $this->actingAs($user, 'sanctum')->deleteJson('/api/v1/profile/avatar');

        $response->assertOk()->assertJsonPath('data.avatar_url', null);
        $this->assertNull($user->refresh()->avatar_asset_id);
        $this->assertDatabaseMissing('storage_assets', ['id' => $asset->id]);
        Storage::disk('public')->assertMissing($asset->path);
    }

    public function test_a_user_with_no_avatar_has_a_null_avatar_url(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/auth/me');

        $response->assertOk()->assertJsonPath('data.avatar_url', null);
    }

    public function test_uploading_an_avatar_never_touches_another_users_record(): void
    {
        $uploader = User::factory()->create();
        $bystander = User::factory()->create();

        $this->actingAs($uploader, 'sanctum')
            ->postJson('/api/v1/profile/avatar', ['avatar' => UploadedFile::fake()->image('me.jpg', 600, 600)])
            ->assertOk();

        $this->assertNull($bystander->refresh()->avatar_asset_id);
    }
}
