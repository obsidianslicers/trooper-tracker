<?php

declare(strict_types=1);

namespace App\Notifications\Admin;

use App\Models\Trooper;

/**
 * A notification that asks an officer to approve or deny something. Every officer who can
 * decide gets their own copy, so once someone decides, the others' copies are forgotten (see
 * ForgetDecidedRequestNotifications) and nobody chases a request that's already handled.
 */
interface AwaitsDecision
{
    /**
     * The key in the stored notification data that holds the id, or list of ids, of what
     * waits for a decision.
     */
    public static function subjectKey(): string;

    /**
     * Whether a stored copy still points at something its officer can decide.
     *
     * @param  array<string, mixed>  $data  The stored notification data.
     */
    public static function isStillPending(array $data, Trooper $officer): bool;
}
