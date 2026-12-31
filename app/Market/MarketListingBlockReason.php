<?php

namespace App\Market;

/**
 * Identifies a safe public reason for rejecting a market escrow operation.
 */
enum MarketListingBlockReason: string
{
    case WritesDisabled = 'writes_disabled';
    case CharacterNotFound = 'character_not_found';
    case CharacterOnline = 'character_online';
    case BuyerInGame = 'buyer_in_game';
    case WarehouseNotFound = 'warehouse_not_found';
    case ItemNotFound = 'item_not_found';
    case ItemChanged = 'item_changed';
    case UnsupportedItem = 'unsupported_item';
    case NotTradable = 'not_tradable';
    case StorageFull = 'storage_full';
    case ListingUnavailable = 'listing_unavailable';
    case OwnListing = 'own_listing';
    case InsufficientCredits = 'insufficient_credits';
    case AuctionUnavailable = 'auction_unavailable';
    case BidTooLow = 'bid_too_low';
    case IdempotencyConflict = 'idempotency_conflict';
    case InvalidItemBytes = 'invalid_item_bytes';
}
