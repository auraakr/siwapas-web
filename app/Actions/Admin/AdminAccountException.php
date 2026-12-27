<?php

namespace App\Actions\Admin;

use RuntimeException;

/**
 * A change to an admin account that the rules do not allow; the message is shown to the owner.
 */
class AdminAccountException extends RuntimeException {}
