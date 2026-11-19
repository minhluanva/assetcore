<?php

namespace App\Console\Commands;

use App\Models\SupportTicket;
use App\Notifications\FlexibleNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendMaintenanceReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'maintenance:send-reminders {--days=3 : Days before scheduled maintenance date}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send automated email reminders to users with upcoming maintenance schedules';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = (int) $this->option('days');
        $targetDate = Carbon::today()->addDays($days);

        $this->info("Checking upcoming maintenance schedules for {$targetDate->format('Y-m-d')} ({$days} days away)...");

        $tickets = SupportTicket::query()
            ->where('type', 'maintenance')
            ->whereIn('status', ['Open', 'In Progress'])
            ->whereDate('scheduled_date', '<=', $targetDate)
            ->whereDate('scheduled_date', '>=', Carbon::today())
            ->with(['user', 'asset'])
            ->get();

        $sentCount = 0;

        foreach ($tickets as $ticket) {
            $user = $ticket->user;
            $asset = $ticket->asset;

            if (! $user || ! $user->email) {
                continue;
            }

            try {
                $user->notify(new FlexibleNotification([
                    'via' => ['mail'],
                    'title' => __('Upcoming Maintenance Reminder'),
                    'message' => __('Reminder: Your assigned device (:code - :name) is scheduled for maintenance on :date.', [
                        'code' => $asset?->Asset_Code ?? 'N/A',
                        'name' => $asset?->asset ?? 'Device',
                        'date' => Carbon::parse($ticket->scheduled_date)->format('d/m/Y'),
                    ]),
                    'actionLabel' => __('View Tickets'),
                    'actionUrl' => url('/user/support-tickets'),
                    'type' => 'warning',
                ]));

                $this->info("Reminder sent to {$user->email} for Asset {$asset?->Asset_Code} (Ticket #{$ticket->id})");
                $sentCount++;
            } catch (\Throwable $e) {
                Log::error("Failed sending maintenance reminder to user {$user->id}: " . $e->getMessage());
            }
        }

        $this->info("Completed. Total reminders sent: {$sentCount}");

        return Command::SUCCESS;
    }
}
