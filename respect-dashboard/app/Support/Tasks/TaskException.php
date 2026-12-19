<?php

namespace App\Support\Tasks;

use RuntimeException;

/** A problem the person can understand and act on; its message is shown to them as it is. */
class TaskException extends RuntimeException {}
