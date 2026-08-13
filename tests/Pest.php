<?php

/*
 * Feature tests boot the full application, so they get Laravel's TestCase.
 * Unit tests stay plain and fast.
 */

pest()->extend(Tests\TestCase::class)->in('Feature');
