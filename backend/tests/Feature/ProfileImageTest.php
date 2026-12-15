<?php

namespace Tests\Feature;

use App\Domain\Wallet\WalletService;
use App\Livewire\Admin\ProfileImageForm;
use App\Livewire\Admin\ProfileImageList;
use App\Models\Permission;
use App\Models\PermissionPreset;
use App\Models\ProfileImage;
use App\Models\ProfileImageUnlock;
use App\Models\StaffUser;
use App\Models\User;
use App\Models\WalletLedgerEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileImageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function admin(): StaffUser
    {
        return StaffUser::factory()->superAdmin()->create();
    }

    private function createImage(int $priceCoins = 0): ProfileImage
    {
        Livewire::actingAs($this->admin(), 'staff')
            ->test(ProfileImageForm::class)
            ->set('priceCoins', $priceCoins)
            ->set('file', UploadedFile::fake()->image('picture.png', 600, 600))
            ->call('save')
            ->assertHasNoErrors();

        return ProfileImage::query()->latest('id')->firstOrFail();
    }

    private function player(string $deposit = '0.00', string $winnings = '0.00'): User
    {
        $user = User::factory()->create();
        $wallet = app(WalletService::class);

        if (bccomp($deposit, '0', 2) > 0) {
            $wallet->creditDeposit($user, $deposit, "seed-deposit:{$user->id}");
        }

        if (bccomp($winnings, '0', 2) > 0) {
            $wallet->creditWinnings($user, $winnings, "seed-winnings:{$user->id}");
        }

        Sanctum::actingAs($user);

        return $user;
    }

    public function test_an_admin_creates_a_picture_stored_as_a_webp_file_in_its_own_bucket(): void
    {
        $image = $this->createImage(150);

        $this->assertSame(150, $image->price_coins);
        Storage::disk('public')->assertExists($image->imageAsset->path);
        $this->assertSame('profile_images', $image->imageAsset->bucket);
        $this->assertSame('image/webp', $image->imageAsset->mime_type);
    }

    public function test_the_picture_is_required_on_create(): void
    {
        Livewire::actingAs($this->admin(), 'staff')
            ->test(ProfileImageForm::class)
            ->call('save')
            ->assertHasErrors('file');

        $this->assertSame(0, ProfileImage::count());
    }

    public function test_editing_changes_only_price_visibility_and_order_never_the_picture(): void
    {
        $image = $this->createImage(100);
        $assetId = $image->image_asset_id;

        Livewire::actingAs($this->admin(), 'staff')
            ->test(ProfileImageForm::class, ['image' => $image])
            ->set('priceCoins', 300)
            ->set('isActive', false)
            ->call('save')
            ->assertHasNoErrors();

        $fresh = $image->fresh();
        $this->assertSame(300, $fresh->price_coins);
        $this->assertFalse($fresh->is_active);
        $this->assertSame($assetId, $fresh->image_asset_id);
    }

    public function test_hide_and_reorder_manage_the_list(): void
    {
        $first = $this->createImage();
        $second = $this->createImage();

        $list = Livewire::actingAs($this->admin(), 'staff')->test(ProfileImageList::class);

        $list->call('moveDown', $first->id);
        $this->assertSame([$second->id, $first->id], ProfileImage::orderBy('display_order')->pluck('id')->all());

        $list->call('toggle', $second->id);
        $this->assertFalse($second->fresh()->is_active);
    }

    public function test_a_picture_already_unlocked_or_in_use_cannot_be_deleted(): void
    {
        $unlocked = $this->createImage(100);
        ProfileImageUnlock::create([
            'user_id' => User::factory()->create()->id,
            'profile_image_id' => $unlocked->id,
            'price_paid' => $unlocked->price_coins,
        ]);

        $inUse = $this->createImage();
        $user = User::factory()->create(['avatar_asset_id' => $inUse->image_asset_id]);

        $list = Livewire::actingAs($this->admin(), 'staff')->test(ProfileImageList::class);

        $list->call('delete', $unlocked->id);
        $this->assertNotNull($list->get('deleteError'));
        $this->assertDatabaseHas('profile_images', ['id' => $unlocked->id]);

        $list->call('delete', $inUse->id);
        $this->assertNotNull($list->get('deleteError'));
        $this->assertDatabaseHas('profile_images', ['id' => $inUse->id]);
        $this->assertNotNull($user->fresh());
    }

    public function test_an_unused_picture_can_be_deleted(): void
    {
        $image = $this->createImage();
        $path = $image->imageAsset->path;

        Livewire::actingAs($this->admin(), 'staff')->test(ProfileImageList::class)->call('delete', $image->id);

        $this->assertDatabaseMissing('profile_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_an_account_without_profile_images_manage_permission_is_forbidden(): void
    {
        $preset = PermissionPreset::create(['name' => 'Nothing']);
        $preset->permissions()->attach(Permission::firstOrCreate(['key' => 'storage.view'], ['label' => 'storage.view', 'group' => 'Operations']));
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);

        $this->actingAs($staff, 'staff')->get(route('admin.profile-images.index'))->assertForbidden();
        $this->actingAs($staff, 'staff')->get(route('admin.profile-images.create'))->assertForbidden();
    }

    public function test_the_catalog_shows_free_and_paid_pictures_with_this_players_ownership(): void
    {
        $free = $this->createImage();
        $paid = $this->createImage(250);
        $this->createImage(); // hidden below
        ProfileImage::query()->latest('id')->first()->update(['is_active' => false]);

        $this->player();

        $data = collect($this->getJson('/api/v1/profile/images')->assertOk()->json('data'))->keyBy('id');

        $this->assertSame(2, $data->count());
        $this->assertNull($data[$free->id]['price_coins']);
        $this->assertTrue($data[$free->id]['unlocked']);
        $this->assertSame(250, $data[$paid->id]['price_coins']);
        $this->assertFalse($data[$paid->id]['unlocked']);
    }

    public function test_selecting_a_free_picture_sets_it_as_the_avatar(): void
    {
        $image = $this->createImage();
        $user = $this->player();

        $this->postJson("/api/v1/profile/images/{$image->id}/select")
            ->assertOk()
            ->assertJsonPath('data.avatar_url', fn ($url) => str_ends_with($url, '.webp'));

        $this->assertSame($image->image_asset_id, $user->fresh()->avatar_asset_id);
    }

    public function test_a_paid_picture_must_be_unlocked_before_it_can_be_selected(): void
    {
        $image = $this->createImage(250);
        $user = $this->player('1000.00');

        $this->postJson("/api/v1/profile/images/{$image->id}/select")->assertStatus(422);
        $this->assertNull($user->fresh()->avatar_asset_id);

        $this->postJson("/api/v1/profile/images/{$image->id}/unlock", ['expected_price' => 250])->assertOk();
        $this->postJson("/api/v1/profile/images/{$image->id}/select")->assertOk();
        $this->assertSame($image->image_asset_id, $user->fresh()->avatar_asset_id);
    }

    public function test_unlocking_charges_the_exact_price_once_and_records_the_entitlement(): void
    {
        $image = $this->createImage(250);
        $user = $this->player('1000.00');

        $this->postJson("/api/v1/profile/images/{$image->id}/unlock", ['expected_price' => 250])
            ->assertOk()
            ->assertJsonPath('data.charged', '250.00')
            ->assertJsonPath('data.already_unlocked', false)
            ->assertJsonPath('data.balance.deposit_balance', '750.00');

        $entry = WalletLedgerEntry::where('user_id', $user->id)->where('type', 'profile_image_unlock')->sole();
        $this->assertSame('-250.00', $entry->amount);
        $this->assertSame("profile_image_unlock:{$image->id}:{$user->id}", $entry->idempotency_key);

        $unlock = ProfileImageUnlock::where('user_id', $user->id)->sole();
        $this->assertSame($image->id, $unlock->profile_image_id);
        $this->assertSame(250, $unlock->price_paid);
        $this->assertSame($entry->id, $unlock->wallet_ledger_entry_id);
    }

    public function test_pressing_unlock_again_never_charges_twice(): void
    {
        $image = $this->createImage(250);
        $user = $this->player('1000.00');

        $this->postJson("/api/v1/profile/images/{$image->id}/unlock", ['expected_price' => 250])->assertOk();
        $this->postJson("/api/v1/profile/images/{$image->id}/unlock", ['expected_price' => 250])
            ->assertOk()
            ->assertJsonPath('data.already_unlocked', true)
            ->assertJsonPath('data.charged', '0.00');

        $this->assertSame(1, ProfileImageUnlock::where('user_id', $user->id)->count());
    }

    public function test_an_unaffordable_unlock_is_refused_and_changes_nothing(): void
    {
        $image = $this->createImage(250);
        $user = $this->player('100.00');

        $this->postJson("/api/v1/profile/images/{$image->id}/unlock", ['expected_price' => 250])
            ->assertStatus(422)
            ->assertJsonPath('error', 'insufficient_balance')
            ->assertJsonPath('required', '250.00');

        $this->assertSame(0, ProfileImageUnlock::count());
        $this->assertSame('100.00', $user->fresh()->wallet->deposit_balance);
    }

    public function test_a_price_raised_after_the_player_confirmed_is_not_charged_until_they_confirm_again(): void
    {
        $image = $this->createImage(250);
        $this->player('1000.00');

        $image->update(['price_coins' => 400]);

        $this->postJson("/api/v1/profile/images/{$image->id}/unlock", ['expected_price' => 250])
            ->assertStatus(409)
            ->assertJsonPath('error', 'price_changed')
            ->assertJsonPath('price', 400);

        $this->postJson("/api/v1/profile/images/{$image->id}/unlock", ['expected_price' => 400])->assertOk();
    }

    public function test_a_free_or_hidden_picture_cannot_be_bought(): void
    {
        $free = $this->createImage();
        $hidden = $this->createImage(250);
        $hidden->update(['is_active' => false]);
        $this->player('1000.00');

        $this->postJson("/api/v1/profile/images/{$free->id}/unlock", ['expected_price' => 1])->assertStatus(409)->assertJsonPath('error', 'not_for_sale');
        $this->postJson("/api/v1/profile/images/{$hidden->id}/unlock", ['expected_price' => 250])->assertStatus(404)->assertJsonPath('error', 'unknown_image');
    }

    public function test_banned_players_cannot_buy(): void
    {
        $image = $this->createImage(250);
        $user = $this->player('1000.00');
        $user->forceFill(['is_banned' => true])->save();

        $this->postJson("/api/v1/profile/images/{$image->id}/unlock", ['expected_price' => 250])->assertForbidden()->assertJsonPath('error', 'ineligible');
    }

    public function test_guests_cannot_list_select_or_unlock(): void
    {
        $image = $this->createImage(250);

        $this->getJson('/api/v1/profile/images')->assertUnauthorized();
        $this->postJson("/api/v1/profile/images/{$image->id}/select")->assertUnauthorized();
        $this->postJson("/api/v1/profile/images/{$image->id}/unlock", ['expected_price' => 250])->assertUnauthorized();
    }
}
