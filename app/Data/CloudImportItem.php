<?php

namespace App\Data;

final class CloudImportItem
{
    public function __construct(
        public string $id,
        public string $name,
        public bool $isFolder,
        public ?string $pathDisplay = null,
        public ?int $size = null,
    ) {}
}
