<?php

namespace App\Services\Sms;

use RuntimeException;

/** A message can't be sent. The text is shown to the admin. */
class SmsException extends RuntimeException {}
