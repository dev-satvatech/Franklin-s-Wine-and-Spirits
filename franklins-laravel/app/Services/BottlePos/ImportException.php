<?php

namespace App\Services\BottlePos;

use RuntimeException;

/** An import that can't start or go on. The message is for staff. */
class ImportException extends RuntimeException {}
