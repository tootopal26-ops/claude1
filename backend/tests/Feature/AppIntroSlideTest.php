<?php

namespace Tests\Feature;

use App\Livewire\Admin\AppIntroSlideForm;
use App\Livewire\Admin\AppIntroSlideList;
use App\Models\AppIntroSlide;
use App\Models\Permission;
use App\Models\PermissionPreset;
use App\Models\StaffUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AppIntroSlideTest extends TestCase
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

    private function createSlide(string $title = 'Play. Compete. Win.'): AppIntroSlide
    {
        Livewire::actingAs($this->admin(), 'staff')
            ->test(AppIntroSlideForm::class)
            ->set('title', $title)
            ->set('subtitle', 'Join real-money esports tournaments in minutes.')
            ->set('image', UploadedFile::fake()->image('slide.png', 1920, 1080))
            ->call('save')
            ->assertHasNoErrors();

        return AppIntroSlide::where('title', $title)->firstOrFail();
    }

    public function test_an_admin_creates_a_slide_that_is_stored_as_two_16_9_webp_files(): void
    {
        $slide = $this->createSlide();

        $this->assertSame('Join real-money esports tournaments in minutes.', $slide->subtitle);

        foreach ([$slide->imageAsset, $slide->thumbnailAsset] as $asset) {
            Storage::disk('public')->assertExists($asset->path);
            $this->assertSame('app_intro_slides', $asset->bucket);
            $this->assertSame('image/webp', $asset->mime_type);
        }
    }

    public function test_title_is_required_and_the_image_must_meet_the_minimum_size(): void
    {
        $component = Livewire::actingAs($this->admin(), 'staff')->test(AppIntroSlideForm::class);

        $component->set('title', '')->call('save')->assertHasErrors('title');
        $component->set('title', 'A slide')->set('image', UploadedFile::fake()->image('small.png', 300, 200))->assertHasErrors('image');

        $this->assertDatabaseCount('app_intro_slides', 0);
    }

    public function test_editing_a_slide_replaces_its_image_and_removes_the_old_files(): void
    {
        $slide = $this->createSlide();
        $oldPaths = [$slide->imageAsset->path, $slide->thumbnailAsset->path];

        Livewire::actingAs($this->admin(), 'staff')
            ->test(AppIntroSlideForm::class, ['slide' => $slide])
            ->set('title', 'Updated title')
            ->set('image', UploadedFile::fake()->image('new.jpg', 1600, 900))
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(1, AppIntroSlide::count());
        $this->assertSame('Updated title', $slide->fresh()->title);

        foreach ($oldPaths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_hide_reorder_and_delete_manage_the_list(): void
    {
        $first = $this->createSlide('One');
        $second = $this->createSlide('Two');

        $list = Livewire::actingAs($this->admin(), 'staff')->test(AppIntroSlideList::class);

        $list->call('moveDown', $first->id);
        $this->assertSame(['Two', 'One'], AppIntroSlide::orderBy('display_order')->pluck('title')->all());

        $list->call('toggle', $second->id);
        $this->assertFalse($second->fresh()->is_active);

        $list->call('delete', $second->id);
        $this->assertDatabaseMissing('app_intro_slides', ['id' => $second->id]);
        $this->assertCount(2, Storage::disk('public')->allFiles(), 'only the first slide\'s two files remain');
    }

    public function test_an_account_without_app_intro_manage_permission_is_forbidden(): void
    {
        $preset = PermissionPreset::create(['name' => 'Nothing']);
        $preset->permissions()->attach(Permission::firstOrCreate(['key' => 'storage.view'], ['label' => 'storage.view', 'group' => 'Operations']));
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);

        $this->actingAs($staff, 'staff')->get(route('admin.app-intro.index'))->assertForbidden();
        $this->actingAs($staff, 'staff')->get(route('admin.app-intro.create'))->assertForbidden();
    }

    public function test_the_public_api_returns_only_enabled_slides_with_a_picture_in_admin_order(): void
    {
        $one = $this->createSlide('One');
        $two = $this->createSlide('Two');
        $hidden = $this->createSlide('Hidden');
        $one->update(['display_order' => 2]);
        $two->update(['display_order' => 1]);
        $hidden->update(['is_active' => false, 'display_order' => 0]);
        AppIntroSlide::create(['title' => 'No picture', 'display_order' => 5]);

        $response = $this->getJson('/api/v1/app-intro')->assertOk();

        $this->assertSame(['Two', 'One'], collect($response->json('data'))->pluck('title')->all());
        $this->assertStringEndsWith('.webp', $response->json('data.0.image_url'));
    }

    public function test_the_app_intro_endpoint_needs_no_authentication(): void
    {
        $this->createSlide();

        $this->getJson('/api/v1/app-intro')->assertOk()->assertJsonCount(1, 'data');
    }
}
