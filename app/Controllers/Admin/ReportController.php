<?php

namespace App\Controllers\Admin;

use App\Core\Date;
use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Enums\AppointmentStatus;
use App\Enums\EnquiryStatus;
use App\Services\AuditLogger;

/**
 * Aggregate summaries of data the system actually stores. Exports contain counts only –
 * no names, emails or phone numbers.
 */
class ReportController
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): string
    {
        [$from, $to] = $this->range($request);

        return view('admin/reports/index', ['from' => $from, 'to' => $to] + $this->summary($from, $to));
    }

    public function export(Request $request): Response
    {
        [$from, $to] = $this->range($request);
        $s = $this->summary($from, $to);
        $this->audit->log('report.exported', null, ['from' => $from->toDateString(), 'to' => $to->toDateString()]);

        $rows = [['Report', 'Group', 'Item', 'Count']];
        foreach ($s['byStatus'] as $label => $count) {
            $rows[] = ['Appointment requests', 'Status', $label, $count];
        }
        foreach ($s['byBranch'] as $row) {
            $rows[] = ['Appointment requests', 'Branch', $row->label, $row->total];
        }
        foreach ($s['byService'] as $row) {
            $rows[] = ['Appointment requests', 'Service', $row->label, $row->total];
        }
        foreach ($s['enquiriesByStatus'] as $label => $count) {
            $rows[] = ['Enquiries', 'Status', $label, $count];
        }
        foreach ($s['productEnquiries'] as $row) {
            $rows[] = ['Catalogue activity', 'Product enquiries', $row->label, $row->total];
        }

        $out = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            // Neutralise spreadsheet formula injection.
            fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v, $row), ',', '"', '\\');
        }
        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);

        $filename = 'innes-report-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        return Response::download($csv, $filename, 'text/csv');
    }

    /** @return array{0: Date, 1: Date} */
    private function range(Request $request): array
    {
        validate($request, [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $from = $request->filled('from') ? Date::parse((string) $request->input('from'))->startOfDay() : Date::now()->subDays(29)->startOfDay();
        $to = $request->filled('to') ? Date::parse((string) $request->input('to'))->endOfDay() : Date::now()->endOfDay();

        return [$from, $to];
    }

    /** @return array<string,int> status value => number of rows created in the range */
    private function countsByStatus(string $table, array $range): array
    {
        $counts = [];
        foreach (DB::table($table)->whereBetween($table.'.created_at', $range)->selectRaw('`status`, COUNT(*) AS `total`')->groupBy('status')->get() as $row) {
            $counts[(string) $row->status] = (int) $row->total;
        }

        return $counts;
    }

    private function summary(Date $from, Date $to): array
    {
        $range = [$from, $to];

        $statusCounts = $this->countsByStatus('appointments', $range);
        $byStatus = [];
        foreach (AppointmentStatus::cases() as $s) {
            $byStatus[$s->label()] = (int) ($statusCounts[$s->value] ?? 0);
        }

        $byBranch = DB::table('appointments')->join('branches', 'branches.id', '=', 'appointments.branch_id')
            ->whereBetween('appointments.created_at', $range)
            ->selectRaw('`branches`.`name` AS `label`, COUNT(*) AS `total`')->groupBy('branches.name')->orderByRaw('`total` DESC')->get();
        $byService = DB::table('appointments')->join('services', 'services.id', '=', 'appointments.service_id')
            ->whereBetween('appointments.created_at', $range)
            ->selectRaw('`services`.`name` AS `label`, COUNT(*) AS `total`')->groupBy('services.name')->orderByRaw('`total` DESC')->get();

        $eCounts = $this->countsByStatus('enquiries', $range);
        $enquiriesByStatus = [];
        foreach (EnquiryStatus::cases() as $s) {
            $enquiriesByStatus[$s->label()] = (int) ($eCounts[$s->value] ?? 0);
        }

        $productEnquiries = DB::table('enquiries')->join('innes_products', 'innes_products.id', '=', 'enquiries.product_id')
            ->whereBetween('enquiries.created_at', $range)
            ->selectRaw('`innes_products`.`name` AS `label`, COUNT(*) AS `total`')->groupBy('innes_products.name')->orderByRaw('`total` DESC')->limit(15)->get();

        foreach ([$byBranch, $byService, $productEnquiries] as $list) {
            foreach ($list as $row) {
                $row->total = (int) $row->total;
            }
        }

        return [
            'totalAppointments' => array_sum($byStatus),
            'byStatus' => $byStatus,
            'byBranch' => $byBranch,
            'byService' => $byService,
            'totalEnquiries' => array_sum($enquiriesByStatus),
            'enquiriesByStatus' => $enquiriesByStatus,
            'productEnquiries' => $productEnquiries,
        ];
    }
}
