<?php

namespace App\Services\Settings;

use RuntimeException;

/** The cache could not be changed or cleared. The message is shown to staff. */
class CacheSettingsException extends RuntimeException {}
