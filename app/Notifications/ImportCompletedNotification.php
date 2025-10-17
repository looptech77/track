<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ImportCompletedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $importType,
        public array $results
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject('Import Completed - ' . ucfirst($this->importType))
            ->line('Your ' . $this->importType . ' import has been completed.')
            ->line('Total records processed: ' . $this->results['total'])
            ->line('Successfully imported: ' . $this->results['successful'])
            ->line('Failed imports: ' . $this->results['failed']);

        if ($this->results['failed'] > 0) {
            $message->line('Please check the import log for details about failed records.')
                   ->line('You may need to correct the data and re-import the failed records.');
        }

        return $message->line('Thank you for using our import system!');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'import_completed',
            'import_type' => $this->importType,
            'results' => $this->results,
            'message' => "Import of {$this->importType} completed. {$this->results['successful']} successful, {$this->results['failed']} failed out of {$this->results['total']} total records.",
            'success_rate' => $this->results['total'] > 0 ? round(($this->results['successful'] / $this->results['total']) * 100, 2) : 0,
        ];
    }
}