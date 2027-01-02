<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $period = (string) $request->query('period', now()->format('Y-m'));
        abort_unless(preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) === 1, 422);

        $report = $this->reportFor($period);

        return Inertia::render('MonthlyReport', ['period' => $period, ...$report]);
    }

    public function export(Request $request): StreamedResponse
    {
        $period = (string) $request->query('period', now()->format('Y-m'));
        abort_unless(preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) === 1, 422);

        $report = $this->reportFor($period);
        $filename = "rent-report-{$period}.csv";

        return response()->streamDownload(function () use ($period, $report): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                return;
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Monthly rent report', $period]);
            fputcsv($output, ['Room', 'Tenant', 'Expected (KSh)', 'Collected (KSh)', 'Balance (KSh)', 'Status', 'Due date']);

            foreach ($report['rooms'] as $room) {
                fputcsv($output, [$room['number'], $room['tenant'] ?? 'Unassigned', $room['expected'], $room['collected'], $room['balance'], $room['status'], $room['due_date']]);
            }

            fputcsv($output, []);
            fputcsv($output, ['Total', '', $report['summary']['expected'], $report['summary']['collected'], $report['summary']['outstanding']]);
            fputcsv($output, ['Expenses (KSh)', $report['summary']['expenses']]);
            fputcsv($output, ['Deposits received (KSh)', $report['summary']['deposits_received']]);
            fputcsv($output, ['Net after expenses (KSh)', $report['summary']['net']]);
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{summary: array{expected: float, collected: float, outstanding: float, expenses: float, net: float, deposits_received: float, paid: int, partial: int, overdue: int}, rooms: Collection<int, array<string, mixed>>}
     */
    private function reportFor(string $period): array
    {
        $rooms = Room::where('status', '!=', 'maintenance')->with(['currentTenant', 'dueDates' => fn ($query) => $query->where('period_covered', $period), 'payments' => fn ($query) => $query->where('period_covered', $period)])
            ->orderBy('room_number')
            ->get();

        $periodDate = now()->parse($period.'-01');
        $rows = $rooms->map(function (Room $room) use ($period, $periodDate): array {
            $collected = (float) $room->payments->sum('amount_paid');
            $dueDate = $room->dueDates->first()?->due_date?->toDateString()
                ?? $periodDate->copy()->addDays($room->due_day - 1)->toDateString();
            $status = match (true) {
                $collected >= (float) $room->monthly_rent => 'paid',
                $collected > 0 => 'partial',
                now()->format('Y-m') > $period && now()->toDateString() > $dueDate => 'overdue',
                default => 'unpaid',
            };

            return [
                'id' => $room->id,
                'number' => $room->room_number,
                'type' => $room->type,
                'tenant' => $room->currentTenant?->name,
                'expected' => (float) $room->monthly_rent,
                'collected' => $collected,
                'balance' => max(0, (float) $room->monthly_rent - $collected),
                'due_date' => $dueDate,
                'status' => $status,
            ];
        });
        $expenses = (float) Expense::whereBetween('expense_date', [$periodDate->copy()->startOfMonth()->toDateString(), $periodDate->copy()->endOfMonth()->toDateString()])->sum('amount');
        $depositsReceived = (float) Tenant::whereBetween('deposit_paid_at', [$periodDate->copy()->startOfMonth()->toDateString(), $periodDate->copy()->endOfMonth()->toDateString()])->sum('deposit_amount');
        $collected = (float) $rows->sum('collected');

        return [
            'summary' => [
                'expected' => (float) $rows->sum('expected'),
                'collected' => $collected,
                'outstanding' => (float) $rows->sum('balance'),
                'expenses' => $expenses,
                'net' => $collected - $expenses,
                'deposits_received' => $depositsReceived,
                'paid' => $rows->where('status', 'paid')->count(),
                'partial' => $rows->where('status', 'partial')->count(),
                'overdue' => $rows->where('status', 'overdue')->count(),
            ],
            'rooms' => $rows->values(),
        ];
    }
}
