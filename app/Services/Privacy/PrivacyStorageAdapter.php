<?php

namespace App\Services\Privacy;

use Illuminate\Support\Facades\Storage;

class PrivacyStorageAdapter
{
    public function delete(string $path): bool
    {
        return Storage::disk('local')->delete($path);
    }

    public function put(string $path, string $contents): bool
    {
        return Storage::disk('local')->put($path, $contents);
    }
}
