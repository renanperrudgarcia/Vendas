<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BackupController extends Controller
{
    public function download()
    {
        $dbPath = config('database.sqlite.database');
        $dbPath = realpath($dbPath) ?: $dbPath;

        if (!file_exists($dbPath)) {
            return back()->with('error', 'Arquivo de banco de dados não encontrado.');
        }

        $dir = storage_path('app/backups');
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $fileName = 'backup_brecho_' . Carbon::now()->format('Y-m-d_H-i-s') . '.sqlite';
        $snapshot = $dir . DIRECTORY_SEPARATOR . $fileName;

        try {
            $pdo = DB::connection()->getPdo();
            $pdo->exec('VACUUM INTO ' . $pdo->quote($snapshot));
        } catch (\Throwable $e) {
            return back()->with('error', 'Falha ao gerar o backup: ' . $e->getMessage());
        }

        return response()->download($snapshot, $fileName)->deleteFileAfterSend(true);
    }
}
