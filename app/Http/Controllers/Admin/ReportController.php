<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\CommissionEntryType;
use App\Enums\ComplaintCategory;
use App\Enums\ComplaintStatus;
use App\Enums\WorkerPublicationStatus;
use App\Enums\WorkerVerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\CommissionTransaction;
use App\Models\Complaint;
use App\Models\Location;
use App\Models\OccupationCategory;
use App\Models\WorkerProfile;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Phase 9 — Admin reports (bookings, workers, finance, complaints).
 *
 * Every report is a read-only view over real database rows with
 * date-range / status / category / location filters, plus a CSV
 * export of exactly the filtered rows.
 *
 * Privacy: CSV exports never contain phone numbers, email addresses,
 * or exact home addresses — even for admins. The only personal data
 * in a report is a person's display name, which admins already see
 * on the matching list pages. Every export is audit-logged
 * (action report.exported) with the report type, filters, and row
 * count. Exports are capped at 5,000 rows (see EXPORT_ROW_LIMIT);
 * a larger filtered set must be narrowed with the filters first.
 *
 * No new migrations: reports read existing tables only.
 */
class ReportController extends Controller
{
    public const EXPORT_ROW_LIMIT = 5000;

    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('reports.view'), 403);

        return Inertia::render('Admin/Reports/Index', [
            'canViewFinance' => $request->user()->can('commissions.manage'),
        ]);
    }

    // ------------------------------------------------------------------
    // Bookings report
    // ------------------------------------------------------------------

    public function bookings(Request $request): Response
    {
        Gate::authorize('viewAny', Booking::class);

        $filters = $this->bookingFilters($request);

        $rows = $this->bookingQuery($filters)
            ->with(['occupation:id,name_en', 'location:id,name_en', 'customer:id,name', 'workerProfile:id,display_name'])
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Booking $b) => $this->bookingRow($b));

        return Inertia::render('Admin/Reports/Bookings', [
            'rows' => $rows,
            'filters' => $filters,
            'statuses' => BookingStatus::values(),
            'categories' => OccupationCategory::orderBy('sort_order')->get(['id', 'name_en'])->all(),
            'locations' => Location::orderBy('sort_order')->get(['id', 'name_en'])->all(),
        ]);
    }

    // ------------------------------------------------------------------
    // Workers report
    // ------------------------------------------------------------------

    public function workers(Request $request): Response
    {
        Gate::authorize('viewAny', WorkerProfile::class);

        $filters = $this->workerFilters($request);

        $rows = $this->workerQuery($filters)
            ->with(['user:id,name', 'occupations:id,name_en', 'locations:id,name_en'])
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (WorkerProfile $w) => $this->workerRow($w));

        return Inertia::render('Admin/Reports/Workers', [
            'rows' => $rows,
            'filters' => $filters,
            'verificationStatuses' => WorkerVerificationStatus::values(),
            'publicationStatuses' => WorkerPublicationStatus::values(),
            'categories' => OccupationCategory::orderBy('sort_order')->get(['id', 'name_en'])->all(),
            'locations' => Location::orderBy('sort_order')->get(['id', 'name_en'])->all(),
        ]);
    }

    // ------------------------------------------------------------------
    // Finance report (owner-only: commissions.manage)
    // ------------------------------------------------------------------

    public function finance(Request $request): Response
    {
        Gate::authorize('viewAny', CommissionTransaction::class);

        $filters = $this->financeFilters($request);

        $rows = $this->financeQuery($filters)
            ->with(['booking:id,booking_number', 'workerProfile:id,display_name'])
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (CommissionTransaction $t) => $this->financeRow($t));

        return Inertia::render('Admin/Reports/Finance', [
            'rows' => $rows,
            'filters' => $filters,
            'totals' => $this->financeTotals($filters),
            'entryTypes' => CommissionEntryType::values(),
        ]);
    }

    // ------------------------------------------------------------------
    // Complaints report
    // ------------------------------------------------------------------

    public function complaints(Request $request): Response
    {
        Gate::authorize('viewAny', Complaint::class);

        $filters = $this->complaintFilters($request);

        $rows = $this->complaintQuery($filters)
            ->with(['booking:id,booking_number', 'filer:id,name'])
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Complaint $c) => $this->complaintRow($c));

        return Inertia::render('Admin/Reports/Complaints', [
            'rows' => $rows,
            'filters' => $filters,
            'statuses' => ComplaintStatus::values(),
            'categories' => ComplaintCategory::values(),
        ]);
    }

    // ------------------------------------------------------------------
    // CSV export — one endpoint per report, same filters as the page.
    // ------------------------------------------------------------------

    public function export(Request $request, string $report): StreamedResponse
    {
        $report = strtolower($report);

        $config = match ($report) {
            'bookings' => [
                'gate' => fn () => Gate::authorize('viewAny', Booking::class),
                'filters' => $this->bookingFilters($request),
                'query' => fn () => $this->bookingQuery($this->bookingFilters($request)),
                'headers' => ['Booking', 'Customer', 'Worker', 'Occupation', 'Location', 'Status', 'Quoted (PKR)', 'Final (PKR)', 'Scheduled At', 'Created At'],
                'row' => fn (Booking $b) => $this->bookingCsvRow($b),
            ],
            'workers' => [
                'gate' => fn () => Gate::authorize('viewAny', WorkerProfile::class),
                'filters' => $this->workerFilters($request),
                'query' => fn () => $this->workerQuery($this->workerFilters($request)),
                'headers' => ['Worker', 'Account Name', 'Occupations', 'Locations', 'Verification', 'Publication', 'Rating', 'Completed Jobs', 'Created At'],
                'row' => fn (WorkerProfile $w) => $this->workerCsvRow($w),
            ],
            'finance' => [
                'gate' => fn () => Gate::authorize('viewAny', CommissionTransaction::class),
                'filters' => $this->financeFilters($request),
                'query' => fn () => $this->financeQuery($this->financeFilters($request)),
                'headers' => ['Booking', 'Worker', 'Type', 'Gross (PKR)', 'Commission (PKR)', 'Worker Amount (PKR)', 'Settled (PKR)', 'Outstanding (PKR)', 'Created At'],
                'row' => fn (CommissionTransaction $t) => $this->financeCsvRow($t),
            ],
            'complaints' => [
                'gate' => fn () => Gate::authorize('viewAny', Complaint::class),
                'filters' => $this->complaintFilters($request),
                'query' => fn () => $this->complaintQuery($this->complaintFilters($request)),
                'headers' => ['Complaint ID', 'Booking', 'Filed By', 'Category', 'Status', 'Created At', 'Resolved At'],
                'row' => fn (Complaint $c) => $this->complaintCsvRow($c),
            ],
            default => null,
        };

        abort_if($config === null, 404);
        ($config['gate'])();

        $rows = $config['query']()->latest('created_at')->limit(self::EXPORT_ROW_LIMIT + 1)->get();
        $truncated = $rows->count() > self::EXPORT_ROW_LIMIT;
        $rows = $rows->take(self::EXPORT_ROW_LIMIT);

        $this->auditLogger->record(
            $request->user(),
            'report.exported',
            Booking::class,
            null,
            null,
            ['report' => $report, 'row_count' => $rows->count(), 'truncated' => $truncated],
            ['filters' => $config['filters']],
        );

        $filename = 'kaamlink-'.$report.'-report-'.now()->format('Y-m-d').'.csv';
        $headers = $config['headers'];
        $rowFn = $config['row'];

        return response()->streamDownload(function () use ($rows, $headers, $rowFn): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                // Phase 11 — neutralise CSV formula injection: display
                // names are user-controlled, and a cell starting with
                // =, +, - or @ executes as a formula when the CSV is
                // opened in a spreadsheet. Prefixing with a single quote
                // keeps the text visible and inert.
                fputcsv($out, array_map(fn ($cell) => self::sanitizeCsvCell($cell), $rowFn($row)));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Phase 11 — CSV formula-injection guard. A cell whose first
     * non-whitespace character is =, +, - or @ (or that starts with a
     * tab / carriage return, which spreadsheets trim away) is prefixed
     * with a single quote so it renders as text, never as a formula.
     */
    private static function sanitizeCsvCell(mixed $cell): mixed
    {
        if (! is_string($cell)) {
            return $cell;
        }

        $trimmed = ltrim($cell, " \t\r\n");

        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$cell;
        }

        return $cell;
    }

    // ------------------------------------------------------------------
    // Filters
    // ------------------------------------------------------------------

    /** @return array<string, mixed> */
    private function bookingFilters(Request $request): array
    {
        return [
            'from' => $this->parseDate($request->query('from')),
            'to' => $this->parseDate($request->query('to')),
            'status' => in_array($request->query('status'), BookingStatus::values(), true) ? $request->query('status') : '',
            'category_id' => $this->parseInt($request->query('category_id')),
            'location_id' => $this->parseInt($request->query('location_id')),
        ];
    }

    /** @return array<string, mixed> */
    private function workerFilters(Request $request): array
    {
        return [
            'from' => $this->parseDate($request->query('from')),
            'to' => $this->parseDate($request->query('to')),
            'verification_status' => in_array($request->query('verification_status'), WorkerVerificationStatus::values(), true) ? $request->query('verification_status') : '',
            'publication_status' => in_array($request->query('publication_status'), WorkerPublicationStatus::values(), true) ? $request->query('publication_status') : '',
            'category_id' => $this->parseInt($request->query('category_id')),
            'location_id' => $this->parseInt($request->query('location_id')),
        ];
    }

    /** @return array<string, mixed> */
    private function financeFilters(Request $request): array
    {
        return [
            'from' => $this->parseDate($request->query('from')),
            'to' => $this->parseDate($request->query('to')),
            'entry_type' => in_array($request->query('entry_type'), CommissionEntryType::values(), true) ? $request->query('entry_type') : '',
            'outstanding_only' => $request->query('outstanding_only') === '1',
        ];
    }

    /** @return array<string, mixed> */
    private function complaintFilters(Request $request): array
    {
        return [
            'from' => $this->parseDate($request->query('from')),
            'to' => $this->parseDate($request->query('to')),
            'status' => in_array($request->query('status'), ComplaintStatus::values(), true) ? $request->query('status') : '',
            'category' => in_array($request->query('category'), ComplaintCategory::values(), true) ? $request->query('category') : '',
        ];
    }

    private function parseDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', trim($value))->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseInt(mixed $value): ?int
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $int = (int) $value;

        return $int > 0 ? $int : null;
    }

    // ------------------------------------------------------------------
    // Queries
    // ------------------------------------------------------------------

    /** @param array<string, mixed> $f */
    private function bookingQuery(array $f): Builder
    {
        return Booking::query()
            ->when($f['from'], fn ($q) => $q->whereDate('created_at', '>=', $f['from']))
            ->when($f['to'], fn ($q) => $q->whereDate('created_at', '<=', $f['to']))
            ->when($f['status'] !== '', fn ($q) => $q->where('status', $f['status']))
            ->when($f['category_id'], function ($q) use ($f): void {
                $q->whereHas('occupation', fn ($o) => $o->where('category_id', $f['category_id']));
            })
            ->when($f['location_id'], fn ($q) => $q->where('location_id', $f['location_id']));
    }

    /** @param array<string, mixed> $f */
    private function workerQuery(array $f): Builder
    {
        return WorkerProfile::query()
            ->when($f['from'], fn ($q) => $q->whereDate('created_at', '>=', $f['from']))
            ->when($f['to'], fn ($q) => $q->whereDate('created_at', '<=', $f['to']))
            ->when($f['verification_status'] !== '', fn ($q) => $q->where('verification_status', $f['verification_status']))
            ->when($f['publication_status'] !== '', fn ($q) => $q->where('publication_status', $f['publication_status']))
            ->when($f['category_id'], fn ($q) => $q->whereHas('occupations', fn ($o) => $o->where('category_id', $f['category_id'])))
            ->when($f['location_id'], fn ($q) => $q->whereHas('locations', fn ($l) => $l->where('locations.id', $f['location_id'])));
    }

    /** @param array<string, mixed> $f */
    private function financeQuery(array $f): Builder
    {
        return CommissionTransaction::query()
            ->when($f['from'], fn ($q) => $q->whereDate('created_at', '>=', $f['from']))
            ->when($f['to'], fn ($q) => $q->whereDate('created_at', '<=', $f['to']))
            ->when($f['entry_type'] !== '', fn ($q) => $q->where('entry_type', $f['entry_type']))
            ->when($f['outstanding_only'], fn ($q) => $q->where('entry_type', 'commission')->whereColumn('commission_amount', '>', 'settled_amount'));
    }

    /** @param array<string, mixed> $f */
    private function complaintQuery(array $f): Builder
    {
        return Complaint::query()
            ->when($f['from'], fn ($q) => $q->whereDate('created_at', '>=', $f['from']))
            ->when($f['to'], fn ($q) => $q->whereDate('created_at', '<=', $f['to']))
            ->when($f['status'] !== '', fn ($q) => $q->where('status', $f['status']))
            ->when($f['category'] !== '', fn ($q) => $q->where('category', $f['category']));
    }

    /** @param array<string, mixed> $f */
    private function financeTotals(array $f): array
    {
        $rows = $this->financeQuery($f)->get();

        return [
            'gross_amount' => round($rows->sum(fn (CommissionTransaction $t) => (float) $t->gross_amount), 2),
            'commission_amount' => round($rows->sum(fn (CommissionTransaction $t) => (float) $t->commission_amount), 2),
            'commission_owed' => round($rows->sum(fn (CommissionTransaction $t) => $t->outstandingAmount()), 2),
            'commission_collected' => round($rows->sum(fn (CommissionTransaction $t) => (float) $t->settled_amount), 2),
            'entries_count' => $rows->count(),
        ];
    }

    // ------------------------------------------------------------------
    // Row projections (Inertia) — names only, never phone/email/address.
    // ------------------------------------------------------------------

    /** @return array<string, mixed> */
    private function bookingRow(Booking $b): array
    {
        return [
            'id' => $b->id,
            'booking_number' => $b->booking_number,
            'customer_name' => $b->customer?->name,
            'worker_name' => $b->workerProfile?->display_name,
            'occupation_name' => $b->occupation?->name_en,
            'location_name' => $b->location?->name_en,
            'status' => $b->status->value,
            'quoted_amount' => $b->quoted_amount,
            'final_amount' => $b->final_amount,
            'scheduled_at' => $b->scheduled_at?->toDateTimeString(),
            'created_at' => $b->created_at?->toDateTimeString(),
        ];
    }

    /** @return array<string, mixed> */
    private function workerRow(WorkerProfile $w): array
    {
        return [
            'id' => $w->id,
            'display_name' => $w->display_name,
            'account_name' => $w->user?->name,
            'occupations' => $w->occupations->pluck('name_en')->values()->all(),
            'locations' => $w->locations->pluck('name_en')->values()->all(),
            'verification_status' => $w->verification_status->value,
            'publication_status' => $w->publication_status->value,
            'average_rating' => $w->average_rating,
            'total_completed_jobs' => $w->total_completed_jobs,
            'created_at' => $w->created_at?->toDateTimeString(),
        ];
    }

    /** @return array<string, mixed> */
    private function financeRow(CommissionTransaction $t): array
    {
        return [
            'id' => $t->id,
            'booking_number' => $t->booking?->booking_number,
            'worker_name' => $t->workerProfile?->display_name,
            'entry_type' => $t->entry_type->value,
            'gross_amount' => $t->gross_amount,
            'commission_amount' => $t->commission_amount,
            'worker_amount' => $t->worker_amount,
            'settled_amount' => $t->settled_amount,
            'outstanding_amount' => $t->outstandingAmount(),
            'created_at' => $t->created_at?->toDateTimeString(),
        ];
    }

    /** @return array<string, mixed> */
    private function complaintRow(Complaint $c): array
    {
        return [
            'id' => $c->id,
            'booking_number' => $c->booking?->booking_number,
            'filed_by_name' => $c->filer?->name,
            'category' => $c->category->value,
            'status' => $c->status->value,
            'created_at' => $c->created_at?->toDateTimeString(),
            'resolved_at' => $c->resolved_at?->toDateTimeString(),
        ];
    }

    // ------------------------------------------------------------------
    // CSV rows — same data as the page, no PII columns.
    // ------------------------------------------------------------------

    /** @return list<mixed> */
    private function bookingCsvRow(Booking $b): array
    {
        $b->loadMissing(['occupation:id,name_en', 'location:id,name_en', 'customer:id,name', 'workerProfile:id,display_name']);

        return [
            $b->booking_number,
            $b->customer?->name,
            $b->workerProfile?->display_name,
            $b->occupation?->name_en,
            $b->location?->name_en,
            $b->status->value,
            $b->quoted_amount,
            $b->final_amount,
            $b->scheduled_at?->toDateTimeString(),
            $b->created_at?->toDateTimeString(),
        ];
    }

    /** @return list<mixed> */
    private function workerCsvRow(WorkerProfile $w): array
    {
        $w->loadMissing(['user:id,name', 'occupations:id,name_en', 'locations:id,name_en']);

        return [
            $w->display_name,
            $w->user?->name,
            $w->occupations->pluck('name_en')->implode(', '),
            $w->locations->pluck('name_en')->implode(', '),
            $w->verification_status->value,
            $w->publication_status->value,
            $w->average_rating,
            $w->total_completed_jobs,
            $w->created_at?->toDateTimeString(),
        ];
    }

    /** @return list<mixed> */
    private function financeCsvRow(CommissionTransaction $t): array
    {
        $t->loadMissing(['booking:id,booking_number', 'workerProfile:id,display_name']);

        return [
            $t->booking?->booking_number,
            $t->workerProfile?->display_name,
            $t->entry_type->value,
            $t->gross_amount,
            $t->commission_amount,
            $t->worker_amount,
            $t->settled_amount,
            $t->outstandingAmount(),
            $t->created_at?->toDateTimeString(),
        ];
    }

    /** @return list<mixed> */
    private function complaintCsvRow(Complaint $c): array
    {
        $c->loadMissing(['booking:id,booking_number', 'filer:id,name']);

        return [
            $c->id,
            $c->booking?->booking_number,
            $c->filer?->name,
            $c->category->value,
            $c->status->value,
            $c->created_at?->toDateTimeString(),
            $c->resolved_at?->toDateTimeString(),
        ];
    }
}
