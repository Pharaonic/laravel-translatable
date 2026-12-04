<?php

declare(strict_types=1);

use Pharaonic\Laravel\Translatable\Tests\RefreshDatabaseTestCase;
use Pharaonic\Laravel\Translatable\Tests\TestCase;

uses(TestCase::class)->in('Feature', 'Unit');
uses(RefreshDatabaseTestCase::class)->in('RefreshDatabase');
