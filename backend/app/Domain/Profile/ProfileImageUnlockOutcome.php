<?php

namespace App\Domain\Profile;

/**
 * What happened to one profile image unlock request. `result` is the stable slug the
 * API returns; the messages are what the player sees. Mirrors SectionUnlockOutcome.
 */
final class ProfileImageUnlockOutcome
{
    public const MESSAGES = [
        'success' => 'Unlocked.',
        'already_unlocked' => "You've already unlocked this picture.",
        'unknown_image' => "That picture isn't available.",
        'not_for_sale' => "This picture isn't locked right now.",
        'price_changed' => 'The price changed. Review it and confirm again.',
        'insufficient_balance' => "You don't have enough coins to unlock this picture.",
        'ineligible' => "This account can't unlock profile pictures.",
    ];

    public function __construct(
        public readonly string $result,
        public readonly ?int $imageId = null,
        public readonly int $price = 0,
        public readonly string $charged = '0.00',
        public readonly string $available = '0.00',
    ) {}

    public function succeeded(): bool
    {
        return $this->result === 'success' || $this->result === 'already_unlocked';
    }

    public function message(): string
    {
        return self::MESSAGES[$this->result] ?? 'This picture could not be unlocked.';
    }
}
