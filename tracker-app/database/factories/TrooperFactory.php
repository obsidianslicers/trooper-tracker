<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Enums\NotificationFrequency;
use App\Enums\TrooperTheme;
use App\Models\Trooper;
use Database\Factories\Base\TrooperFactory as BaseTrooperFactory;
use Illuminate\Support\Facades\Hash;

class TrooperFactory extends BaseTrooperFactory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->firstName().' '.$this->faker->lastName();

        return array_merge(parent::definition(), [
            Trooper::EMAIL => $this->faker->unique()->safeEmail(),
            Trooper::DISPLAY_NAME => $name,
            Trooper::LEGAL_NAME => $name,
            Trooper::DISPLAY_COSTUME_ID => null,
            Trooper::NOTIFICATION_FREQUENCY => NotificationFrequency::INSTANT,
            Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE,
            Trooper::MEMBERSHIP_ROLE => MembershipRole::MEMBER,
            Trooper::THEME => TrooperTheme::STORMTROOPER,
            Trooper::SETUP_COMPLETED_AT => now(),
        ]);
    }

    public function asSystemOwner(): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::MEMBERSHIP_ROLE => MembershipRole::SYSTEM_OWNER,
            Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE,
        ]);
    }

    public function asStaffOfficer(): static
    {
        return $this->state(fn(array $attributes): array => [
            Trooper::MEMBERSHIP_ROLE => MembershipRole::STAFF_OFFICER,
            Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE,
        ]);
    }

    public function asModerator(): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::MEMBERSHIP_ROLE => MembershipRole::MODERATOR,
            Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE,
        ]);
    }

    public function asEventCoordinator(): static
    {
        return $this->state(fn(array $attributes): array => [
            Trooper::MEMBERSHIP_ROLE => MembershipRole::EVENT_COORDINATOR,
            Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE,
        ]);
    }

    public function asMember(): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::MEMBERSHIP_ROLE => MembershipRole::MEMBER,
            Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE,
        ]);
    }

    public function asVisitor(): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::MEMBERSHIP_ROLE => MembershipRole::VISITOR,
            Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE,
        ]);
    }

    public function withEmail(string $email): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::EMAIL => $email,
        ]);
    }

    public function withInvalidEmail(): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::EMAIL => fake()->uuid().'invalid-email',
        ]);
    }

    public function asUntrusted(string $reason = 'Claimed credit for an unapproved costume'): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::IS_UNTRUSTED => true,
            Trooper::UNTRUSTED_REASON => $reason,
            Trooper::UNTRUSTED_AT => now(),
        ]);
    }

    public function asPending(): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::MEMBERSHIP_STATUS => MembershipStatus::PENDING,
        ]);
    }

    public function withDisplayName(string $display_name): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::DISPLAY_NAME => $display_name,
        ]);
    }

    public function withLegalName(string $legal_name): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::LEGAL_NAME => $legal_name,
        ]);
    }

    public function withNotificationFrequency(NotificationFrequency $frequency): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::NOTIFICATION_FREQUENCY => $frequency,
        ]);
    }

    public function withSetupCompleted(): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::SETUP_COMPLETED_AT => now(),
        ]);
    }

    public function withSetupIncomplete(): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::SETUP_COMPLETED_AT => null,
        ]);
    }

    public function withGuardian(Trooper $guardian): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::GUARDIAN_ID => $guardian->{Trooper::ID},
        ]);
    }

    public function asActive(): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::MEMBERSHIP_STATUS => MembershipStatus::ACTIVE,
        ]);
    }

    public function asDenied(): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::MEMBERSHIP_STATUS => MembershipStatus::DENIED,
        ]);
    }

    public function asRetired(): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::MEMBERSHIP_STATUS => MembershipStatus::RETIRED,
        ]);
    }

    public function withVerifiedEmail(): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::EMAIL_VERIFIED_AT => now(),
        ]);
    }

    public function withUnverifiedEmail(): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::EMAIL_VERIFIED_AT => null,
        ]);
    }

    public function withPassword(string $password): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::PASSWORD => Hash::make($password),
        ]);
    }

    public function asMinor(): static
    {
        return $this->state(fn (array $attributes): array => [
            Trooper::DATE_OF_BIRTH => now()->subYears(15),
        ]);
    }
}
