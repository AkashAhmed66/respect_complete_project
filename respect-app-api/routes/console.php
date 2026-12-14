<?php

use Illuminate\Support\Facades\Schedule;

// Expired API tokens pile up otherwise.
Schedule::command('sanctum:prune-expired --hours=24')->daily();
