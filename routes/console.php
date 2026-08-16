<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('relayforge:status', function (): void {
    $this->info('RelayForge is ready.');
})->purpose('Check the RelayForge application status');
