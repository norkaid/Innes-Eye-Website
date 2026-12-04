<?php

namespace App\Controllers\Admin;

use App\Core\Date;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditLogger;
use App\Services\ContentTransfer;
use RuntimeException;

/**
 * Super Admin page to download all website content as one file and load such a file
 * into this site (e.g. moving content from a PC to the live site).
 */
class ContentTransferController
{
    public function __construct(private ContentTransfer $transfer, private AuditLogger $audit) {}

    public function index(): string
    {
        return view('admin/content-transfer', ['summary' => $this->transfer->summary()]);
    }

    public function export(Request $request): Response
    {
        $includeDemo = $request->boolean('include_demo');
        $file = $this->transfer->exportFile($includeDemo);
        $this->audit->log('content.exported', null, ['include_demo' => $includeDemo, 'bytes' => strlen($file)]);

        return Response::download($file, 'innes-content-'.Date::now()->format('Y-m-d-His').'.json.gz', 'application/gzip');
    }

    public function import(Request $request): Response
    {
        validate($request, [
            'file' => ['required', 'file', 'max:'.(64 * 1024)],
            'confirm' => ['accepted'],
        ], [
            'confirm.accepted' => 'Tick the box to confirm that matching items on this site will be overwritten.',
        ], ['file' => 'export file']);

        $upload = $request->file('file');
        $name = strtolower($upload->originalName);
        if (! str_ends_with($name, '.json.gz') && ! str_ends_with($name, '.json')) {
            return back()->withErrors(['file' => 'Choose the .json.gz file downloaded from "Export content".']);
        }

        try {
            $data = $this->transfer->readFile($upload->contents());
            $result = $this->transfer->import($data);
        } catch (RuntimeException $e) {
            return back()->withErrors(['file' => 'Nothing was imported. '.$e->getMessage()]);
        }

        $this->audit->log('content.imported', null, ['counts' => $result]);

        return redirect_route('admin.content-transfer.index')->with('import_result', $result)
            ->with('success', 'Content imported. Check the website and the admin pages to make sure everything looks right.');
    }
}
