<?php

namespace App\Services;

use RuntimeException;

/**
 * Raised when a coupon cannot be redeemed at placement time even though it
 * passed preview — typically a usage-limit race.
 */
class CouponUnavailableException extends RuntimeException {}
