<?php

namespace App\Console\Commands;

use App\Models\Fee\FeeAssignment;
use Illuminate\Console\Command;

class ProcessLateFees extends Command
{
    protected $signature = 'fees:process-late-fee
                            {--grace-days=15 : Days after due date before late fee applies}
                            {--rate=2 : Late fee percentage per month}
                            {--cap=500 : Maximum late fee per assignment}';

    protected $description = 'Apply late fees to overdue fee assignments';

    public function handle(): int
    {
        $graceDays = (int) $this->option('grace-days');
        $rate = (float) $this->option('rate');
        $cap = (float) $this->option('cap');

        $overdueAssignments = FeeAssignment::whereIn('status', ['pending', 'partial'])
            ->where('paid_amount', '<', \DB::raw('final_amount'))
            ->whereNotNull('due_date_ad')
            ->where('due_date_ad', '<', now()->subDays($graceDays))
            ->get();

        if ($overdueAssignments->isEmpty()) {
            $this->info('No overdue assignments found.');
            return Command::SUCCESS;
        }

        $count = 0;

        foreach ($overdueAssignments as $assignment) {
            $balance = $assignment->final_amount - $assignment->paid_amount;
            $dueDate = \Carbon\Carbon::parse($assignment->due_date_ad);
            $monthsOverdue = max(1, $dueDate->diffInMonths(now()));

            $lateFee = min($balance * $rate / 100 * $monthsOverdue, $cap);

            if ($lateFee > 0) {
                $assignment->increment('final_amount', $lateFee);
                $assignment->update(['status' => 'overdue']);
                $count++;
            }
        }

        $this->info("Late fee applied to {$count} assignment(s).");
        return Command::SUCCESS;
    }
}
