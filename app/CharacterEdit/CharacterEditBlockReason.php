<?php

namespace App\CharacterEdit;

/**
 * Describes stable rejection reasons returned by the administrator character editor.
 */
enum CharacterEditBlockReason: string
{
    case WritesDisabled = 'writes_disabled';
    case PermissionDenied = 'permission_denied';
    case CharacterNotFound = 'character_not_found';
    case CharacterOnline = 'character_online';
    case InvalidValue = 'invalid_value';
    case ClassChangeUnavailable = 'class_change_unavailable';
    case NothingToChange = 'nothing_to_change';
    case IdempotencyConflict = 'idempotency_conflict';
    case OperationInProgress = 'operation_in_progress';
}
