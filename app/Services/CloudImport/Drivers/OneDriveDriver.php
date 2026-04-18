<?php

namespace App\Services\CloudImport\Drivers;

use App\Data\CloudImportItem;
use App\Models\CloudImportConnection;
use App\Services\CloudImport\CloudTokenManager;
use App\Services\CloudImport\Contracts\CloudFilesystemDriver;
use App\Support\CloudStorageFilename;
use Illuminate\Support\Facades\Http;

class OneDriveDriver implements CloudFilesystemDriver
{
    public function __construct(
        protected CloudTokenManager $tokens
    ) {}

    public function listFolder(CloudImportConnection $connection, ?string $folderId): iterable
    {
        $this->tokens->ensureValidAccessToken($connection);

        $url = $folderId === null || $folderId === 'root'
            ? 'https://graph.microsoft.com/v1.0/me/drive/root/children?$top=200'
            : 'https://graph.microsoft.com/v1.0/me/drive/items/'.rawurlencode($folderId).'/children?$top=200';

        $next = $url;

        while ($next) {
            $response = Http::withToken($connection->access_token)->get($next);

            if (! $response->successful()) {
                throw new \RuntimeException('OneDrive list: '.$response->body());
            }

            $data = $response->json();
            foreach ($data['value'] ?? [] as $item) {
                $folder = ($item['folder'] ?? null) !== null;
                yield new CloudImportItem(
                    id: $item['id'],
                    name: $item['name'] ?? 'unknown',
                    isFolder: $folder,
                    pathDisplay: $item['name'] ?? null,
                    size: isset($item['size']) ? (int) $item['size'] : null,
                );
            }

            $next = $data['@odata.nextLink'] ?? null;
        }
    }

    public function downloadFile(CloudImportConnection $connection, string $fileId, ?string $pathHint = null): string
    {
        $this->tokens->ensureValidAccessToken($connection);

        $meta = Http::withToken($connection->access_token)
            ->get('https://graph.microsoft.com/v1.0/me/drive/items/'.rawurlencode($fileId));

        if (! $meta->successful()) {
            throw new \RuntimeException('OneDrive metadata: '.$meta->body());
        }

        $body = $meta->json();
        $downloadUrl = is_array($body) ? ($body['@microsoft.graph.downloadUrl'] ?? null) : null;
        if ($downloadUrl) {
            $bin = Http::get($downloadUrl);

            return $bin->successful() ? $bin->body() : throw new \RuntimeException('OneDrive download URL failed');
        }

        $response = Http::withToken($connection->access_token)
            ->get('https://graph.microsoft.com/v1.0/me/drive/items/'.rawurlencode($fileId).'/content');

        if (! $response->successful()) {
            throw new \RuntimeException('OneDrive download: '.$response->body());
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

        foreach ($this->listFolder($connection, 'root') as $item) {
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
            ->post('https://graph.microsoft.com/v1.0/me/drive/root/children', [
                'name' => $label,
                'folder' => new \stdClass,
                '@microsoft.graph.conflictBehavior' => 'fail',
            ]);

        if ($response->status() === 409) {
            foreach ($this->listFolder($connection, 'root') as $item) {
                if ($item->isFolder && $item->name === $label) {
                    $connection->forceFill([
                        'export_folder_id' => $item->id,
                        'export_folder_name' => $label,
                    ])->save();

                    return $item->id;
                }
            }
        }

        if (! $response->successful()) {
            throw new \RuntimeException('OneDrive create folder: '.$response->body());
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
        $mime = str_ends_with(strtolower($safe), '.csv') ? 'text/csv' : (str_ends_with(strtolower($safe), '.xml') ? 'application/xml' : 'application/pdf');

        $url = 'https://graph.microsoft.com/v1.0/me/drive/items/'.rawurlencode($parentFolderId).':/'.rawurlencode($safe).':/content';

        $response = Http::withToken($connection->access_token)
            ->withHeaders(['Content-Type' => $mime])
            ->withBody($binary, $mime)
            ->put($url);

        if (! $response->successful()) {
            throw new \RuntimeException('OneDrive upload: '.$response->body());
        }
    }
}
