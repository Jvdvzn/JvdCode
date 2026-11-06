<?php

namespace App\Services;

use RuntimeException;

/**
 * A checkout cannot proceed. The message is safe to render to the customer.
 */
class CheckoutException extends RuntimeException {}
