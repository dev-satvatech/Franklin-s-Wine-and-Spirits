<?php

namespace App\Services\Orders;

use RuntimeException;

/** A status change that is not allowed. The message is written for staff. */
class OrderWorkflowException extends RuntimeException {}
