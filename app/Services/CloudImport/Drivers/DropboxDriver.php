<?php

namespace App\Services\CloudImport\Drivers;

use App\Data\CloudImportItem;
use App\Models\CloudImportConnection;
use App\Services\CloudImport\CloudTokenManager;
use App\Services\CloudImport\Contracts\CloudFilesystemDriver;
use App\Support\CloudStorageFilename;
use Illuminate\Support\Facades\Http;

class DropboxDriver implements CloudFilesystemDriver
{
    public function __construct(
        protected CloudTokenManager $tokens
    ) {}

    public function listFolder(CloudImportConnection $connection, ?string $folderId): iterable
    {
        $this->tokens->ensureValidAccessToken($connection);

        $path = $folderId ?? '';
        $cursor = null;

        while (true) {
            $isContinue = $cursor !== null;
            $payload = $isContinue
                ? ['cursor' => $cursor]
                : ['path' => $path, 'recursive' => false];

            $url = $isContinue
                ? 'https://api.dropboxapi.com/2/files/list_folder/continue'
                : 'https://api.dropboxapi.com/2/files/list_folder';

            $response = Http::withToken($connection->access_token)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post($url, $payload);

            if (! $response->successful()) {
                throw new \RuntimeException('Dropbox list_folder: '.$response->body());
            }

            $data = $response->json();
            foreach ($data['entries'] ?? [] as $entry) {
                $tag = $entry['.tag'] ?? '';
                yield new CloudImportItem(
                    id: $entry['path_display'] ?? $entry['path_lower'] ?? '',
                    name: $entry['name'] ?? 'unknown',
                    isFolder: $tag === 'folder',
                    pathDisplay: $entry['path_display'] ?? null,
                    size: isset($entry['size']) ? (int) $entry['size'] : null,
                );
            }

            if (! ($data['has_more'] ?? false)) {
                break;
            }

            $cursor = $data['cursor'] ?? null;
            if ($cursor === null) {
                break;
            }
        }
    }

    public function downloadFile(CloudImportConnection $connection, string $fileId, ?string $pathHint = null): string
    {
        $this->tokens->ensureValidAccessToken($connection);

        $path = $pathHint ?? $fileId;

        $response = Http::withToken($connection->access_token)
            ->withHeaders([
                'Dropbox-API-Arg' => json_encode(['path' => $path]),
            ])
            ->get('https://content.dropboxapi.com/2/files/download');

        if (! $response->successful()) {
            throw new \RuntimeException('Dropbox download: '.$response->body());
        }

        return $response->body();
    }

    public function ensureExportFolder(CloudImportConnection $connection): string
    {
        if ($connection->export_folder_id) {
            return $connection->export_folder_id;
        }

        $this->tokens->ensureValidAccessToken($connection);

        $label = (string) config('cloud_import.export_folder_name', 'IMH Invoicer Exports');
        $path = '/'.trim($label, '/');

        $response = Http::withToken($connection->access_token)
            ->withHeaders(['Content-Type' => 'application/json'])
            ->post('https://api.dropboxapi.com/2/files/create_folder_v2', [
                'path' => $path,
                'autorename' => false,
            ]);

        if (! $response->successful() && $response->status() !== 409) {
            throw new \RuntimeException('Dropbox create_folder: '.$response->body());
        }

        $connection->forceFill([
            'export_folder_id' => $path,
            'export_folder_name' => trim($path, '/'),
        ])->save();

        return $path;
    }

    public function uploadFile(CloudImportConnection $connection, string $parentFolderId, string $filename, string $binary): void
    {
        $this->tokens->ensureValidAccessToken($connection);

        $safe = CloudStorageFilename::safe($filename);
        $parent = rtrim($parentFolderId, '/');
        $path = ($parent === '' ? '' : $parent).'/'.$safe;

        $response = Http::withToken($connection->access_token)
            ->withHeaders([
                'Content-Type' => 'application/octet-stream',
                'Dropbox-API-Arg' => json_encode([
                    'path' => $path,
                    'mode' => 'add',
                    'autorename' => true,
                    'mute' => false,
                    'strict_conflict' => false,
                ]),
            ])
            ->withBody($binary, 'application/octet-stream')
            ->post('https://content.dropboxapi.com/2/files/upload');

        if (! $response->successful()) {
            throw new \RuntimeException('Dropbox upload: '.$response->body());
        }
    }
}
