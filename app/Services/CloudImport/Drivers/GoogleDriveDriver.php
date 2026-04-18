<?php

namespace App\Services\CloudImport\Drivers;

use App\Data\CloudImportItem;
use App\Models\CloudImportConnection;
use App\Services\CloudImport\CloudTokenManager;
use App\Services\CloudImport\Contracts\CloudFilesystemDriver;
use App\Support\CloudStorageFilename;
use Illuminate\Support\Facades\Http;

class GoogleDriveDriver implements CloudFilesystemDriver
{
    public function __construct(
        protected CloudTokenManager $tokens
    ) {}

    public function listFolder(CloudImportConnection $connection, ?string $folderId): iterable
    {
        $this->tokens->ensureValidAccessToken($connection);

        $parent = $folderId ?? 'root';
        $pageToken = null;

        do {
            $q = rawurlencode("'{$parent}' in parents and trashed = false");
            $url = 'https://www.googleapis.com/drive/v3/files?q='.$q.'&fields=nextPageToken,files(id,name,mimeType,size)&pageSize=100';
            if ($pageToken) {
                $url .= '&pageToken='.rawurlencode($pageToken);
            }

            $response = Http::withToken($connection->access_token)->get($url);

            if (! $response->successful()) {
                throw new \RuntimeException('Google Drive list: '.$response->body());
            }

            $data = $response->json();
            foreach ($data['files'] ?? [] as $file) {
                $mime = $file['mimeType'] ?? '';
                yield new CloudImportItem(
                    id: $file['id'],
                    name: $file['name'] ?? 'unknown',
                    isFolder: $mime === 'application/vnd.google-apps.folder',
                    pathDisplay: $file['name'] ?? null,
                    size: isset($file['size']) ? (int) $file['size'] : null,
                );
            }

            $pageToken = $data['nextPageToken'] ?? null;
        } while ($pageToken !== null);
    }

    public function downloadFile(CloudImportConnection $connection, string $fileId, ?string $pathHint = null): string
    {
        $this->tokens->ensureValidAccessToken($connection);

        $response = Http::withToken($connection->access_token)
            ->get('https://www.googleapis.com/drive/v3/files/'.rawurlencode($fileId).'?alt=media');

        if (! $response->successful()) {
            throw new \RuntimeException('Google Drive download: '.$response->body());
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
        $escaped = addcslashes($label, '\\\'');

        $q = rawurlencode("mimeType='application/vnd.google-apps.folder' and name='{$escaped}' and 'root' in parents and trashed=false");
        $search = Http::withToken($connection->access_token)
            ->get('https://www.googleapis.com/drive/v3/files?q='.$q.'&fields=files(id,name)&pageSize=5');

        $files = $search->successful() ? ($search->json('files') ?? []) : [];
        if ($search->successful() && isset($files[0]['id'])) {
            $id = $files[0]['id'];
        } else {
            $create = Http::withToken($connection->access_token)
                ->asJson()
                ->post('https://www.googleapis.com/drive/v3/files', [
                    'name' => $label,
                    'mimeType' => 'application/vnd.google-apps.folder',
                    'parents' => ['root'],
                ]);

            if (! $create->successful()) {
                throw new \RuntimeException('Google Drive create folder: '.$create->body());
            }

            $id = $create->json('id');
        }

        $connection->forceFill([
            'export_folder_id' => $id,
            'export_folder_name' => $label,
        ])->save();

        return $id;
    }

    public function uploadFile(CloudImportConnection $connection, string $parentFolderId, string $filename, string $binary): void
    {
        $this->tokens->ensureValidAccessToken($connection);

        $safe = CloudStorageFilename::safe($filename);
        $mime = str_ends_with(strtolower($safe), '.csv') ? 'text/csv' : (str_ends_with(strtolower($safe), '.xml') ? 'application/xml' : 'application/pdf');

        $upload = Http::withToken($connection->access_token)
            ->withBody($binary, $mime)
            ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=media');

        if (! $upload->successful()) {
            throw new \RuntimeException('Google Drive upload (media): '.$upload->body());
        }

        $fileId = $upload->json('id');
        if (! $fileId) {
            throw new \RuntimeException('Google Drive upload: missing file id.');
        }

        $patch = Http::withToken($connection->access_token)->patch(
            'https://www.googleapis.com/drive/v3/files/'.rawurlencode((string) $fileId).'?addParents='.rawurlencode($parentFolderId).'&removeParents=root'
        );

        if (! $patch->successful()) {
            throw new \RuntimeException('Google Drive upload (move): '.$patch->body());
        }
    }
}
