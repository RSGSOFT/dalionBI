<?php

use Illuminate\Support\Facades\Schedule;

// Object schedules live in the panel; this only wakes the worker. It allows one active copy.
Schedule::command('dalion:work')->everyMinute();
