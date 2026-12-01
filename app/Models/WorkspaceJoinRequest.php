<?php

namespace App\Models;

use Database\Factories\WorkspaceJoinRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A request from a user to join a workspace, made through its invitation link
 * and waiting for an owner's approval.
 */
#[Fillable(['user_id'])]
class WorkspaceJoinRequest extends Model
{
    /** @use HasFactory<WorkspaceJoinRequestFactory> */
    use HasFactory;

    /**
     * Get the workspace the user wants to join.
     *
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * Get the user who wants to join.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
