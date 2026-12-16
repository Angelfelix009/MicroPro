<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DatabaseBackupController extends Controller
{
    private function disk(): string
    {
        return config('backup.backup.destination.disks')[0] ?? 'local';
    }

    private function folder(): string
    {
        return config('backup.backup.name');
    }

    public function index()
    {
        Gate::authorize('database.backup');

        $disk = $this->disk();
        $folder = $this->folder();

        $files = Storage::disk($disk)->allFiles($folder);

        $backups = collect($files)
            ->filter(fn ($file) => str_ends_with($file, '.zip') || str_ends_with($file, '.sql'))
            ->map(function ($file) use ($disk) {
        return [
            'path' => $file,
            'name' => basename($file),
            'size_mb' => round(Storage::disk($disk)->size($file) / 1048576, 2),
            'created_at' => date('Y-m-d H:i:s', Storage::disk($disk)->lastModified($file)),
        ];
    })
        ->sortByDesc('created_at')
        ->values();

        return view('settings.backups', compact('backups'));
    }

    public function store()
    {
        Gate::authorize('database.backup');

        $exitCode = Artisan::call('backup:run', ['--only-db' => true]);

        if ($exitCode !== 0) {
            return back()->with('error', 'Backup failed: ' . Artisan::output());
        }

        return back()->with('success', 'Database backup created successfully.');
    }

    public function download(string $filename): StreamedResponse
    {
        Gate::authorize('database.backup');

        $filePath = $this->folder() . '/' . basename($filename);

        abort_unless(Storage::disk($this->disk())->exists($filePath), 404);

        return Storage::disk($this->disk())->download($filePath);
    }

    public function destroy(string $filename)
    {
        Gate::authorize('database.backup');

        $filePath = $this->folder() . '/' . basename($filename);

        if (Storage::disk($this->disk())->exists($filePath)) {
            Storage::disk($this->disk())->delete($filePath);
        }

        return back()->with('success', 'Backup file deleted.');
    }
}