<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

class ReportGeneratedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $filename,
        public string $reportType
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $downloadUrl = route('reports.download', ['filename' => basename($this->filename)]);
        
        return (new MailMessage)
            ->subject('Report Generated - ' . ucfirst($this->reportType))
            ->line('Your ' . $this->reportType . ' report has been generated successfully.')
            ->line('The report is ready for download and will be available for 7 days.')
            ->action('Download Report', $downloadUrl)
            ->line('If you have any questions, please contact support.');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'report_generated',
            'report_type' => $this->reportType,
            'filename' => $this->filename,
            'download_url' => route('reports.download', ['filename' => basename($this->filename)]),
            'message' => "Your {$this->reportType} report has been generated and is ready for download.",
            'expires_at' => now()->addDays(7)->toISOString(),
        ];
    }
}