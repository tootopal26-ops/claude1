<?php

namespace App\Domain\Onboarding;

use App\Domain\Media\ManagedImageService;
use App\Models\AppIntroSlide;
use App\Models\AuditLog;
use App\Models\StaffUser;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Admin operations on the app's onboarding carousel slides. Same guarantees
 * as the leaderboard/home banners: one transaction plus an audit entry per
 * change, images written before the record points at them, and old files
 * removed only after the record has been saved without them.
 */
class AppIntroSlideService
{
    public function __construct(private readonly ManagedImageService $images) {}

    /**
     * @param  array{title: string, subtitle: ?string, is_active: bool, display_order: int, focal_x: int, focal_y: int}  $data
     *
     * @throws ValidationException
     */
    public function save(?AppIntroSlide $slide, array $data, ?UploadedFile $image, StaffUser $actor): AppIntroSlide
    {
        $isNew = $slide === null;
        $slide ??= new AppIntroSlide;
        $stored = null;
        $replaced = [];

        try {
            DB::transaction(function () use ($slide, $data, $image, $actor, &$stored, &$replaced) {
                $slide->fill([
                    'title' => $data['title'],
                    'subtitle' => $data['subtitle'] ?: null,
                    'is_active' => $data['is_active'],
                    'display_order' => $data['display_order'],
                    'focal_x' => $data['focal_x'],
                    'focal_y' => $data['focal_y'],
                ])->save();

                if ($image !== null) {
                    $stored = $this->images->store($image, 'app_intro_slides', $data['focal_x'], $data['focal_y'], $actor, $slide);
                    $replaced = [$slide->image_asset_id, $slide->thumbnail_asset_id];

                    $slide->image_asset_id = $stored['image']->id;
                    $slide->thumbnail_asset_id = $stored['thumbnail']->id;
                    $slide->save();
                }
            });
        } catch (\Throwable $e) {
            if ($stored !== null) {
                $this->images->discard($actor, $stored['image'], $stored['thumbnail']);
            }

            throw $e;
        }

        $this->images->discard($actor, ...array_filter($replaced));

        AuditLog::record($isNew ? 'app_intro_slide.created' : 'app_intro_slide.updated', $actor, $slide, [
            'is_active' => $slide->is_active,
            'display_order' => $slide->display_order,
            'image_replaced' => $image !== null,
        ]);

        return $slide;
    }

    public function delete(AppIntroSlide $slide, StaffUser $actor): void
    {
        $assets = array_filter([$slide->image_asset_id, $slide->thumbnail_asset_id]);
        $id = $slide->id;

        DB::transaction(fn () => $slide->delete());

        $this->images->discard($actor, ...$assets);

        AuditLog::record('app_intro_slide.deleted', $actor, null, ['id' => $id]);
    }

    public function setActive(AppIntroSlide $slide, bool $active, StaffUser $actor): void
    {
        $slide->update(['is_active' => $active]);

        AuditLog::record($active ? 'app_intro_slide.enabled' : 'app_intro_slide.disabled', $actor, $slide);
    }

    public function move(AppIntroSlide $slide, int $direction, StaffUser $actor): void
    {
        DB::transaction(function () use ($slide, $direction, $actor) {
            $ordered = AppIntroSlide::query()->orderBy('display_order')->orderBy('id')->lockForUpdate()->get()->values();
            $index = $ordered->search(fn (AppIntroSlide $candidate) => $candidate->id === $slide->id);
            $target = $index === false ? false : $index + $direction;

            if ($index === false || $target < 0 || $target >= $ordered->count()) {
                return;
            }

            $list = $ordered->all();
            [$list[$index], $list[$target]] = [$list[$target], $list[$index]];

            foreach (array_values($list) as $position => $item) {
                if ($item->display_order !== $position + 1) {
                    $item->update(['display_order' => $position + 1]);
                }
            }

            AuditLog::record('app_intro_slide.reordered', $actor, $slide, ['direction' => $direction > 0 ? 'down' : 'up']);
        });
    }
}
