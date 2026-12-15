<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Tes fungsional (gaya Pest) di folder Feature memakai TestCase Laravel dan
| database bersih per tes. Tes berbasis kelas mendeklarasikan trait sendiri.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');
