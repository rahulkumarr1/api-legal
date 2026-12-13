<?php

namespace App\Console\Commands;

use App\Models\Agreement;
use App\Services\AgreementMailService;
use App\Services\AgreementWorkflowService;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Sends renewal reminders exactly 90, 60 and 30 days before an agreement's
 * tenure end date.
 *
 * The reminders are idempotent: the thresholds already sent are stored on the
 * agreement (renewal_reminders_sent), so re-running the command on the same
 * day never sends the same reminder twice.
 */
class RenewalReminderCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'agreement:renewal-reminder
                            {--days= : Only process one threshold (90, 60 or 30)}
                            {--dry-run : List what would be sent without queueing mail}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send renewal reminder emails 90, 60 and 30 days before agreement expiry';

    /**
     * Default reminder thresholds, in days before expiry.
     */
    private const THRESHOLDS = [90, 60, 30];

    /**
     * Execute the console command.
     */
    public function handle(AgreementWorkflowService $workflow, AgreementMailService $mailService): int
    {
        $thresholds = $this->resolveThresholds();

        if ($thresholds === []) {
            $this->error('Invalid --days value. Use 90, 60 or 30.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $today = Carbon::today();
        $processed = 0;

        foreach ($thresholds as $days) {
            // The reminder is due on exactly one calendar day: expiry - N days.
            $target = $today->copy()->addDays($days)->toDateString();

            $agreements = Agreement::with('employee')
                ->whereDate('tenure_end', $target)
                ->get();

            foreach ($agreements as $agreement) {
                $alreadySent = in_array(
                    $days,
                    array_map('intval', (array) ($agreement->renewal_reminders_sent ?? [])),
                    true
                );

                if ($alreadySent) {
                    $this->line("Skipped {$agreement->agreement_no}: {$days}-day reminder already sent.");

                    continue;
                }

                $owner = $agreement->employee;

                if ($owner === null) {
                    $this->warn("Skipped {$agreement->agreement_no}: agreement has no owner.");

                    continue;
                }

                if ($dryRun) {
                    $this->info(sprintf(
                        '[dry-run] Would send %d-day reminder for %s to %s (expires %s).',
                        $days,
                        $agreement->agreement_no,
                        $owner->email,
                        $agreement->tenure_end?->toDateString() ?? 'n/a',
                    ));
                    $processed++;

                    continue;
                }

                $mailService->sendRenewalReminder($workflow->mailPayload($agreement), $days);

                $sentThresholds = array_map('intval', (array) ($agreement->renewal_reminders_sent ?? []));
                $sentThresholds[] = $days;

                $agreement->forceFill([
                    'renewal_reminders_sent' => array_values(array_unique($sentThresholds)),
                ])->save();

                $this->info(sprintf(
                    'Queued %d-day renewal reminder for %s to %s.',
                    $days,
                    $agreement->agreement_no,
                    $owner->email,
                ));

                $processed++;
            }
        }

        $this->info($processed === 0
            ? 'No renewal reminders due today.'
            : "{$processed} renewal reminder(s) processed.");

        return self::SUCCESS;
    }

    /**
     * @return array<int, int>
     */
    private function resolveThresholds(): array
    {
        $days = $this->option('days');

        if ($days === null || $days === '') {
            return self::THRESHOLDS;
        }

        $days = (int) $days;

        return in_array($days, self::THRESHOLDS, true) ? [$days] : [];
    }
}
