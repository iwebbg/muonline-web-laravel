<?php

namespace App\CharacterServices;

/**
 * Identifies a stable public reason why a character service was rejected.
 */
enum CharacterServiceBlockReason: string
{
    case WritesDisabled = 'writes_disabled';
    case ServiceDisabled = 'service_disabled';
    case CharacterNotFound = 'character_not_found';
    case CharacterOnline = 'character_online';
    case NameTaken = 'name_taken';
    case SameName = 'same_name';
    case InvalidClass = 'invalid_class';
    case InvalidName = 'invalid_name';
    case EquippedItems = 'equipped_items';
    case AllocatedSkills = 'allocated_skills';
    case IdentityDependencyUnavailable = 'identity_dependency_unavailable';
    case InterServerBusy = 'inter_server_busy';
    case SameClassFamily = 'same_class_family';
    case InvalidQuantity = 'invalid_quantity';
    case MaximumResetsReached = 'maximum_resets_reached';
    case PointLimitExceeded = 'point_limit_exceeded';
    case ResetPolicyUnsupported = 'reset_policy_unsupported';
    case InsufficientCredits = 'insufficient_credits';
    case IdempotencyConflict = 'idempotency_conflict';
    case OperationInProgress = 'operation_in_progress';
    case UnexpectedError = 'unexpected_error';
    case RefundUnconfirmed = 'refund_unconfirmed';
}
