<?php

namespace App\Services\CloudImport;

use App\Services\CloudImport\Contracts\CloudFilesystemDriver;
use App\Services\CloudImport\Drivers\BoxDriver;
use App\Services\CloudImport\Drivers\DropboxDriver;
use App\Services\CloudImport\Drivers\GoogleDriveDriver;
use App\Services\CloudImport\Drivers\OneDriveDriver;
use InvalidArgumentException;

class CloudDriverFactory
{
    public function forProvider(string $provider): CloudFilesystemDriver
    {
        return match ($provider) {
            'dropbox' => app(DropboxDriver::class),
            'google_drive' => app(GoogleDriveDriver::class),
            'onedrive' => app(OneDriveDriver::class),
            'box' => app(BoxDriver::class),
            default => throw new InvalidArgumentException("Unknown cloud provider [$provider]"),
        };
    }
}
