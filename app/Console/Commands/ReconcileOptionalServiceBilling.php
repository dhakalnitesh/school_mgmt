<?php

namespace App\Console\Commands;

use App\Models\AcademicYear;
use App\Services\Billing\OptionalServiceBillingService;
use Illuminate\Console\Command;

class ReconcileOptionalServiceBilling extends Command
{
    protected $signature = 'billing:reconcile-optional-services {--academic-year=}';
    protected $description = 'Create missing FeeDueItems for optional service enrollments';

    public function handle(OptionalServiceBillingService $service): int
    {
        $academicYearId = $this->option('academic-year');

        if (!$academicYearId) {
            $activeYear = AcademicYear::where('is_active', true)->first();
            if (!$activeYear) {
                $this->error('No academic year specified or active.');
                return 1;
            }
            $academicYearId = $activeYear->id;
        }

        $academicYear = AcademicYear::find($academicYearId);
        if (!$academicYear) {
            $this->error('Academic year not found.');
            return 1;
        }

        $bsMonths = $this->getBsMonths($academicYear->start_miti, $academicYear->end_miti);

        if (empty($bsMonths)) {
            $this->warn('No months in this academic year.');
            return 0;
        }

        $count = $service->generateForAll((int) $academicYearId, $bsMonths);

        $this->info("Created {$count} FeeDueItems for optional services.");
        return 0;
    }

    private function getBsMonths(string $fromMiti, string $toMiti): array
    {
        $fromParts = explode('-', $fromMiti);
        $toParts = explode('-', $toMiti);

        $fromYear = (int) ($fromParts[0] ?? 0);
        $fromMonth = (int) ($fromParts[1] ?? 0);
        $toYear = (int) ($toParts[0] ?? 0);
        $toMonth = (int) ($toParts[1] ?? 0);

        $months = [];
        $y = $fromYear;
        $m = $fromMonth;

        while ($y < $toYear || ($y === $toYear && $m <= $toMonth)) {
            $months[] = ['year' => $y, 'month' => $m];
            $m++;
            if ($m > 12) {
                $m = 1;
                $y++;
            }
        }

        return $months;
    }
}