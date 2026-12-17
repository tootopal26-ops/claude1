<?php

namespace App\Livewire\Admin;

use App\Domain\Notifications\NotificationService;
use App\Models\AuditLog;
use App\Models\Tournament;
use App\Models\TournamentEntry;
use App\Models\User;
use App\Rules\AppLink;
use App\Support\Portal;
use App\Support\RolePermissions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
class NotificationCompose extends Component
{
    use WithFileUploads;

    /** Purely organizational — never a real Android channel (the app posts every push to one). */
    public const array CATEGORIES = [
        'tournament' => 'Tournament',
        'wallet' => 'Wallet',
        'promotional' => 'Promotional',
        'system' => 'System',
    ];

    public string $title = '';

    public string $body = '';

    public ?TemporaryUploadedFile $image = null;

    public string $linkUrl = '';

    public string $category = '';

    public string $audienceType = 'all';

    /** @var array<int, int> */
    public array $selectedUserIds = [];

    public string $userSearch = '';

    public ?int $tournamentId = null;

    public string $idempotencyKey = '';

    public bool $sending = false;

    public bool $sent = false;

    /**
     * Friendly names for validation messages only; the rules are unchanged.
     *
     * @var array<string, string>
     */
    protected $validationAttributes = [
        'body' => 'message',
        'audienceType' => 'audience',
        'selectedUserIds' => 'selected users',
        'tournamentId' => 'tournament',
    ];

    public function mount(): void
    {
        $this->idempotencyKey = (string) Str::uuid();
    }

    /**
     * @return Collection<int, User>
     */
    public function getSearchResultsProperty()
    {
        if ($this->userSearch === '') {
            return collect();
        }

        return User::where('username', 'like', "%{$this->userSearch}%")
            ->whereNotIn('id', $this->selectedUserIds)
            ->orderBy('username')
            ->limit(20)
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    public function getSelectedUsersProperty()
    {
        if ($this->selectedUserIds === []) {
            return collect();
        }

        return User::whereIn('id', $this->selectedUserIds)->orderBy('username')->get();
    }

    public function addUser(int $userId): void
    {
        if (! in_array($userId, $this->selectedUserIds, true)) {
            $this->selectedUserIds[] = $userId;
        }

        $this->userSearch = '';
    }

    public function removeUser(int $userId): void
    {
        $this->selectedUserIds = array_values(array_filter(
            $this->selectedUserIds,
            fn (int $id) => $id !== $userId,
        ));
    }

    public function send(): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('notifications.send'), 403);

        if ($this->sending || $this->sent) {
            return;
        }

        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:1000'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'linkUrl' => ['nullable', 'string', 'max:255', new AppLink],
            'category' => ['nullable', 'in:'.implode(',', array_keys(self::CATEGORIES))],
            'audienceType' => ['required', 'in:all,selected_users,tournament_participants'],
            'selectedUserIds' => $this->audienceType === 'selected_users'
                ? ['required', 'array', 'min:1']
                : ['array'],
            'tournamentId' => $this->audienceType === 'tournament_participants'
                ? ['required', 'exists:tournaments,id']
                : ['nullable'],
        ], attributes: ['linkUrl' => 'redirect link']);

        $this->sending = true;

        $recipients = match ($this->audienceType) {
            'all' => User::where('is_banned', false)->get(),
            'selected_users' => User::whereIn('id', $this->selectedUserIds)->get(),
            'tournament_participants' => User::whereIn(
                'id',
                TournamentEntry::where('tournament_id', $this->tournamentId)
                    ->where('status', 'confirmed')
                    ->pluck('user_id'),
            )->get(),
        };

        $batch = app(NotificationService::class)->notify(
            recipients: $recipients,
            type: 'admin_broadcast',
            title: $this->title,
            body: $this->body,
            data: array_filter([
                'deep_link' => $this->linkUrl !== '' ? $this->linkUrl : null,
                'category' => $this->category !== '' ? $this->category : null,
            ], fn (?string $value) => $value !== null),
            audienceType: $this->audienceType,
            audienceMeta: array_filter([
                'selected_user_ids' => $this->audienceType === 'selected_users' ? $this->selectedUserIds : null,
                'tournament_id' => $this->audienceType === 'tournament_participants' ? $this->tournamentId : null,
            ], fn ($value) => $value !== null),
            createdByStaff: Auth::guard('staff')->user(),
            idempotencyKey: $this->idempotencyKey,
            image: $this->image,
        );

        // A distinct, role-scoped record alongside the batch itself — the only thing
        // Customer Support's "per notification sent" salary rule and the Customer Support
        // Activity report key off; a Manager or any other staff member sending a broadcast
        // never generates this entry.
        if (Auth::guard('staff')->user()->role === RolePermissions::CUSTOMER_SUPPORT) {
            AuditLog::record('customer_support.notification_sent', Auth::guard('staff')->user(), $batch, [
                'recipient_count' => $batch->recipient_count,
            ]);
        }

        $this->sending = false;
        $this->sent = true;

        // devices_targeted_count is already known at this point (set synchronously in
        // notify(), before any push job has run) — a recipient count with zero devices
        // targeted is told to the admin right away, not reported as an unqualified success.
        session()->flash(
            'status',
            $batch->devices_targeted_count === 0 && $batch->recipient_count > 0
                ? "Saved to {$batch->recipient_count} player(s)' in-app notifications. None of them have a registered device, so no push notification was sent to any phone — see Notifications for delivery details once this is more broadly configured."
                : "Notification saved for {$batch->recipient_count} player(s); push queued for {$batch->devices_targeted_count} device(s). See Notifications for delivery results.",
        );

        $this->redirectRoute(Portal::routeName('notifications.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.admin.notification-compose', [
            'tournaments' => Tournament::orderByDesc('scheduled_start_at')->limit(50)->get(),
        ]);
    }
}
