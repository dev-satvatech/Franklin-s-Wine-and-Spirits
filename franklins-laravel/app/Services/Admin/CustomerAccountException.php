<?php

namespace App\Services\Admin;

use RuntimeException;

/** Something on a customer's account that could not be done. The message is written for staff. */
class CustomerAccountException extends RuntimeException {}
