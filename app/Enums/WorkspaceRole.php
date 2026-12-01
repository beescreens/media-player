<?php

namespace App\Enums;

/**
 * The role of a member inside a workspace. Owners manage the workspace; members use it.
 */
enum WorkspaceRole: string
{
    case Owner = 'owner';
    case Member = 'member';
}
