<?php

namespace App\Services\CloudImport\Contracts;

use App\Data\CloudImportItem;
use App\Models\CloudImportConnection;

interface CloudFilesystemDriver
{
    /**
     * @return iterable<int, CloudImportItem>
     */
    public function listFolder(CloudImportConnection $connection, ?string $folderId): iterable;

    public function downloadFile(CloudImportConnection $connection, string $fileId, ?string $pathHint = null): string;

    /**
     * Create (or reuse) a dedicated export folder and persist ids on the connection when first created.
     */
    public function ensureExportFolder(CloudImportConnection $connection): string;

    /**
     * Upload a file into an existing folder (provider-specific folder id / path).
     */
    public function uploadFile(CloudImportConnection $connection, string $parentFolderId, string $filename, string $binary): void;
}
