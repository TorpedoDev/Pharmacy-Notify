<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BackupService;

class BackupController extends Controller
{
    public function index(BackupService $backups)
    {
        return view('admin.backups.index', [
            'backups' => $backups->all(),
            'keepDays' => (int) config('backup.keep_days'),
            'autoEnabled' => (bool) config('backup.enabled'),
            'autoTime' => config('backup.time'),
        ]);
    }

    public function store(BackupService $backups)
    {
        try {
            $backups->create();
            $backups->prune();
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('admin.backups.index')->with('error', __('custom.Backup failed, check the server log'));
        }

        return redirect()->route('admin.backups.index')->with('success', __('custom.Backup created'));
    }

    public function download(BackupService $backups, string $name)
    {
        $path = $backups->path($name);

        abort_unless($path, 404);

        return response()->download($path, $name);
    }

    public function destroy(BackupService $backups, string $name)
    {
        abort_unless($backups->delete($name), 404);

        return redirect()->route('admin.backups.index')->with('success', __('custom.Backup deleted'));
    }
}
