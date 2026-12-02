<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Services\BackupService;
use Illuminate\Http\Request;

class BackupController extends Controller
{
    public function index(BackupService $service)
    {
        return view('backups.index', ['backups' => $service->listing()]);
    }

    public function store(Request $request, BackupService $service)
    {
        $filename = $service->create();
        Activity::create(['user_id' => $request->user()->id, 'action' => 'backup_created', 'description' => 'إنشاء نسخة احتياطية: '.$filename]);

        return redirect()->route('backups.index')->with('success', 'تم إنشاء النسخة. نزّلها واحتفظ بها على جهاز آخر.');
    }

    public function download(string $filename, BackupService $service)
    {
        return response()->download($service->path($filename), $filename, ['Content-Type' => 'application/json']);
    }
}
