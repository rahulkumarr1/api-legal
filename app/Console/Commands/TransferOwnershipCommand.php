<?php

namespace App\Console\Commands;

use App\Models\Agreement;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Transfers every agreement owned by a departing employee to another active
 * employee, so renewal reminders and workflow notifications go to the new
 * owner.
 *
 * Usage: php artisan agreement:transfer-ownership {employee_id} {new_employee_id} [--dry-run]
 */
class TransferOwnershipCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'agreement:transfer-ownership
                            {employee_id : The departing employee (current owner)}
                            {new_employee_id : The active employee receiving the agreements}
                            {--dry-run : List what would be transferred without saving}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Transfer agreement ownership from departing employee to new employee';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $employeeId = (int) $this->argument('employee_id');
        $newEmployeeId = (int) $this->argument('new_employee_id');

        // Validate that both employees exist and are active.
        $employee = User::find($employeeId);
        $newEmployee = User::find($newEmployeeId);

        if ($employee === null) {
            $this->error("Employee with ID {$employeeId} not found.");

            return self::FAILURE;
        }

        if ($newEmployee === null) {
            $this->error("New employee with ID {$newEmployeeId} not found.");

            return self::FAILURE;
        }

        if ((int) $employee->id === (int) $newEmployee->id) {
            $this->error('The departing and receiving employees must be different.');

            return self::FAILURE;
        }

        if (! $newEmployee->is_active) {
            $this->error("New employee {$newEmployee->name} is not active.");

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');

        // Every agreement owned by the departing employee, regardless of status:
        // drafts, pending approvals and completed agreements all carry the owner
        // and therefore the renewal reminder recipient.
        $agreements = Agreement::where('user_id', $employeeId)->get();

        if ($agreements->isEmpty()) {
            $this->info("No agreements found for employee {$employee->name}.");

            return self::SUCCESS;
        }

        $transferred = 0;
        $failed = 0;

        foreach ($agreements as $agreement) {
            if ($dryRun) {
                $this->info("[dry-run] Would transfer {$agreement->agreement_no} to {$newEmployee->name}");
                $transferred++;

                continue;
            }

            try {
                if ($agreement->transferOwnership($newEmployeeId)) {
                    $transferred++;
                    $this->info("Transferred agreement {$agreement->agreement_no} to {$newEmployee->name}");
                } else {
                    $failed++;
                    $this->error("Failed to transfer agreement {$agreement->agreement_no}");
                }
            } catch (\Throwable $exception) {
                $failed++;
                $this->error("Error transferring agreement {$agreement->agreement_no}: ".$exception->getMessage());
            }
        }

        $this->info("Summary: {$transferred} agreement(s) ".($dryRun ? 'would be ' : '')."transferred, {$failed} failed.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
