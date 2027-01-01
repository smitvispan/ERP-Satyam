<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\RegisterWorkbook;
use App\Services\SheetMapping;
use App\Services\SourceWorkbook;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class SourceReportController extends Controller
{
    private const FORMS = [594, 595, 596, 598, 599, 600, 601, 602, 603, 604, 605];

    private function inventory(Request $request): array
    {
        abort_unless($request->user()->role === 'Admin', 403);
        $files = json_decode(file_get_contents(base_path('docs/phase0-files.json')), true, 512, JSON_THROW_ON_ERROR);

        return collect($files)->reject(fn (array $file): bool => str_starts_with($file['name'], '~$'))->keyBy('id')->all();
    }

    public function index(Request $request): View
    {
        $files = $this->inventory($request);
        $forms = [];
        foreach (json_decode(file_get_contents(base_path('docs/phase0-sheets.json')), true) as $sheet) {
            if (in_array($sheet['id'], self::FORMS, true)) {
                $label = match ($sheet['sheet']) {
                    'SMR HR 01' => 'Employee details',
                    'SMR HR 05' => 'Leave application',
                    'SMR PST 02' => 'Purchase requisition',
                    'SMR PROD 02' => 'Monthly production vs dispatch',
                    'SMR QC 05' => 'Material test certificate',
                    'MARCH2026' => 'Stock sheet - verify March vs October before use',
                    default => array_values($sheet['headers'][1] ?? [])[1] ?? '',
                };
                $forms[$sheet['id']][] = $sheet['sheet'].' - '.$label;
            }
        }

        return view('modules.source-reports', compact('files', 'forms'));
    }

    private function source(Request $request, int $id): array
    {
        $file = $this->inventory($request)[$id] ?? null;
        abort_unless($file && in_array(strtolower($file['ext']), ['pdf', 'xlsx', 'xls', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'ppt', 'pptx', 'ppsx', 'txt'], true), 404);
        $root = realpath('C:/satyam');
        $path = $root ? realpath($root.DIRECTORY_SEPARATOR.$file['path']) : false;
        abort_unless($path && str_starts_with($path, $root.DIRECTORY_SEPARATOR) && is_file($path), 404);
        abort_unless(hash_equals($file['sha'], hash_file('sha256', $path)), 409, 'Source changed. Review the new revision before opening it.');

        return [$file, $path];
    }

    public function original(Request $request, int $id): Response
    {
        [$file,$path] = $this->source($request, $id);
        AuditLogger::log('Reports', $id, 'OriginalDownload');

        return response()->download($path, $file['name']);
    }

    public function sheet(Request $request, int $id, int $tab): Response|View
    {
        [$file,$path] = $this->source($request, $id);
        abort_unless(in_array($id, self::FORMS, true) && $tab > 0 && $tab <= 30, 404);
        $book = new SourceWorkbook($path, $tab);
        $disk = Storage::disk('local');
        $directory = 'reports/'.$request->user()->id.'/'.$file['sha'].'/'.$tab;
        $version = $request->string('version')->toString();
        $changes = [];
        $title = '';
        if ($version !== '') {
            abort_unless(Str::isUuid($version), 404);
            $saved = $disk->json($directory.'/'.$version.'.json');
            abort_unless($saved, 404);
            $changes = $saved['changes'];
            $title = $saved['title'];
        }
        $params = compact('id', 'tab');
        if ($request->has('entry') && $version === '') {
            $params['entry'] = $request->integer('entry');
            [$changes,$title] = RegisterWorkbook::fill($params['entry'], $id.'/'.$tab, $book);
        }
        $mapping = SheetMapping::REPORTS[$id.'/'.$tab] ?? null;
        $plants = $departments = [];
        $more = false;
        $batch = 1;
        if ($mapping && $version === '' && ! $request->has('entry')) {
            $plants = DB::table('plants')->orderBy('code')->pluck('name', 'id');
            if ($mapping[1] === 'employees') {
                $departments = DB::table('departments')->orderBy('name')->get(['plant_id', 'id', 'name']);
            }
            if ($request->has('plant')) {
                $validated = $request->validate(['plant' => 'required|integer|min:0', 'month' => 'required|date_format:Y-m', 'batch' => 'nullable|integer|min:1|max:100000', 'department' => 'nullable|integer|min:0']);
                $batch = $request->integer('batch', 1);
                $params += $validated;
                [$changes,$title,$more] = SheetMapping::generate($book, $id.'/'.$tab, $request->integer('plant') ?: null, $validated['month'], $batch, $request->integer('department') ?: null);
                if ($request->has('snapshot')) {
                    abort_unless($request->input('snapshot') === hash('sha256', serialize($changes)), 409, 'ERP records changed. Refresh this report before saving.');
                }
            }
        }
        if ($request->isMethod('post')) {
            $input = $request->validate(['title' => 'required|string|max:90', 'changes' => 'required|json|max:2000000']);
            $updates = json_decode($input['changes'], true);
            abort_unless(is_array($updates), 422);
            $changes = array_replace($changes, $updates);
            $book->validateChanges($changes);
            $version = (string) Str::uuid();
            $payload = ['title' => $input['title'], 'changes' => $changes, 'date' => now()->toDateTimeString()];
            abort_unless($disk->put($directory.'/'.$version.'.json', json_encode($payload, JSON_THROW_ON_ERROR)), 500);
            AuditLogger::log('Reports', $id, 'Saved', ['sheet' => $tab], ['version' => $version]);

            return redirect()->route('sources.sheet', compact('id', 'tab', 'version'))->with('ok', 'Report saved as a new copy.');
        }
        if ($request->boolean('excel')) {
            AuditLogger::log('Reports', $id, 'ExcelDownload', null, compact('version', 'tab'));

            return response($book->downloadCopy($changes), 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Content-Disposition' => 'attachment; filename="'.Str::slug($book->name).'-copy.xlsx"']);
        }
        $versions = [];
        foreach ($disk->files($directory) as $key) {
            $entry = $disk->json($key);
            $versions[pathinfo($key, PATHINFO_FILENAME)] = $entry['date'].' - '.$entry['title'];
        }
        arsort($versions);
        $rows = $book->rows * $book->cols > 12000 ? max(20, intdiv(6000, $book->cols)) : $book->rows;
        $start = max(1, min($book->rows, $request->integer('start', 1)));

        return view('modules.source-reports', compact('mapping', 'plants', 'departments', 'more', 'batch', 'book', 'params', 'title', 'changes', 'version', 'versions', 'rows', 'start'));
    }
}
