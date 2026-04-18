<?php

namespace App\Services\CloudImport\Drivers;

use App\Data\CloudImportItem;
use App\Models\CloudImportConnection;
use App\Services\CloudImport\CloudTokenManager;
use App\Services\CloudImport\Contracts\CloudFilesystemDriver;
use App\Support\CloudStorageFilename;
use Illuminate\Support\Facades\Http;

class BoxDriver implements CloudFilesystemDriver
{
    public function __construct(
        protected CloudTokenManager $tokens
    ) {}

    public function listFolder(CloudImportConnection $connection, ?string $folderId): iterable
    {
        $this->tokens->ensureValidAccessToken($connection);

        $id = $folderId ?? '0';
        $offset = 0;
        $limit = 1000;

        while (true) {
            $response = Http::withToken($connection->access_token)
                ->get('https://api.box.com/2.0/folders/'.rawurlencode($id).'/items', [
                    'limit' => $limit,
                    'offset' => $offset,
                    'fields' => 'id,name,size,type',
                ]);

            if (! $response->successful()) {
                throw new \RuntimeException('Box list: '.$response->body());
            }

            $data = $response->json();
            $entries = $data['entries'] ?? [];
            foreach ($entries as $entry) {
                $type = $entry['type'] ?? '';
                yield new CloudImportItem(
                    id: $entry['id'],
                    name: $entry['name'] ?? 'unknown',
                    isFolder: $type === 'folder',
                    pathDisplay: $entry['name'] ?? null,
                    size: isset($entry['size']) ? (int) $entry['size'] : null,
                );
            }

            $offset += count($entries);
            if (count($entries) < $limit) {
                break;
            }
        }
    }

    public function downloadFile(CloudImportConnection $connection, string $fileId, ?string $pathHint = null): string
    {
        $this->tokens->ensureValidAccessToken($connection);

        $response = Http::withToken($connection->access_token)
            ->get('https://api.box.com/2.0/files/'.rawurlencode($fileId).'/content');

        if (! $response->successful()) {
            throw new \RuntimeException('Box download: '.$response->body());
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

        foreach ($this->listFolder($connection, '0') as $item) {
            if ($item->isFolder && $item->name === $label) {
                $connection->forceFill([
                    'export_folder_id' => $item->id,
                    'export_folder_name' => $label,
                ])->save();

                return $item->id;
            }
        }

        $response = Http::withToken($connection->access_token)
            ->asJson()
            ->post('https://api.box.com/2.0/folders', [
                'name' => $label,
                'parent' => ['id' => '0'],
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Box create folder: '.$response->body());
        }

        $id = $response->json('id');
        $connection->forceFill([
            'export_folder_id' => $id,
            'export_folder_name' => $label,
        ])->save();

        return (string) $id;
    }

    public function uploadFile(CloudImportConnection $connection, string $parentFolderId, string $filename, string $binary): void
    {
        $this->tokens->ensureValidAccessToken($connection);

        $safe = CloudStorageFilename::safe($filename);

        $response = Http::withToken($connection->access_token)
            ->asMultipart()
            ->attach(
                'attributes',
                json_encode([
                    'name' => $safe,
                    'parent' => ['id' => $parentFolderId],
                ]),
                null,
                ['Content-Type' => 'application/json']
            )
            ->attach('file', $binary, $safe)
            ->post('https://upload.box.com/api/2.0/files/content');

        if (! $response->successful()) {
            throw new \RuntimeException('Box upload: '.$response->body());
        }
    }
}
