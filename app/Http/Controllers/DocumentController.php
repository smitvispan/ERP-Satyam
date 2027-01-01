<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PlantScope;
use App\Services\RegisterExport;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Process\Process;

class DocumentController extends Controller
{
    public static function csv(Builder $query, string $area): Response
    {
        $team = $area === 'Team';
        $fields = $team ? [] : collect($area === 'Overview' ? config('registers') : [config('registers')[$area]])->flatMap(fn (array $labels): array => array_slice($labels, 1))->unique()->values()->all();

        return response()->streamDownload(function () use ($query, $fields, $team): void {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            $write = function (array $cells) use ($out): void {
                fputcsv($out, array_map(function (mixed $cell): string {
                    $text = (string) $cell;

                    return preg_match('/^[\s\x00]*[=+@-]/u', $text) ? "'".$text : $text;
                }, $cells), ',', '"', '');
            };
            if ($team) {
                $write(['Name', 'Email', 'Role']);
                foreach (User::orderBy('name')->cursor() as $user) {
                    $write([$user->name, $user->email, $user->role]);
                }
            } else {
                $write(['Module', 'Reference', 'Name', 'Date', 'Until', 'Quantity / amount', 'Status', 'Owner', ...$fields, 'Notes', 'Created', 'Updated', 'Details JSON']);
                foreach ($query->orderByDesc('e.id')->cursor() as $row) {
                    $data = json_decode($row->details ?? '{}', true);
                    $write([$row->area, $row->ref, $row->title, $row->day, $row->until, RegisterExport::displayQuantity($row), $row->status, $row->name, ...array_map(fn (string $label): mixed => $data[strtolower(str_replace(' ', '_', $label))] ?? '', $fields), $row->notes, $row->created_at, $row->updated_at, $row->details]);
                }
            }
            fclose($out);
        }, Str::slug($area).'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function pdf(Request $request, int $id): Response
    {
        $record = PlantScope::entries()->whereNull('deleted_at')->find($id);
        $user = $request->user();
        abort_unless($record && $user->permits($record->area) && ($record->area !== 'Leave' || $record->owner == $user->id || in_array($user->role, ['Admin', 'HR'], true)), 404);
        $details = json_decode($record->details ?? '{}', true);
        $employeeName = $record->area === 'Leave' ? DB::table('users')->where('id', $record->owner)->value('name') : null;
        $dir = storage_path('app/private/'.Str::uuid());
        File::ensureDirectoryExists($dir);
        try {
            File::put($dir.'/document.html', view('document', compact('record', 'details', 'employeeName'))->render());
            $chrome = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
            $process = new Process([$chrome, '--headless', '--disable-background-networking', '--no-first-run', '--no-pdf-header-footer', '--user-data-dir='.$dir.'/profile', '--print-to-pdf='.$dir.'/out.pdf', 'file:///'.str_replace(['\\', ' '], ['/', '%20'], $dir).'/document.html']);
            $process->setTimeout(40)->mustRun();
            $bytes = File::get($dir.'/out.pdf');
            abort_unless(str_starts_with($bytes, '%PDF'), 500);

            return response($bytes, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.Str::slug($record->area.'-'.$record->ref).'.pdf"', 'Cache-Control' => 'private, no-store']);
        } finally {
            File::deleteDirectory($dir);
        }
    }
}
