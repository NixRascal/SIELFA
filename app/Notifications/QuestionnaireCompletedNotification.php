<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Questionnaire;

class QuestionnaireCompletedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $questionnaire;
    protected $totalResponses;

    /**
     * Create a new notification instance.
     */
    public function __construct(Questionnaire $questionnaire, int $totalResponses)
    {
        $this->questionnaire = $questionnaire;
        $this->totalResponses = $totalResponses;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->subject('Periode Survei Berakhir - ' . $this->questionnaire->title)
                    ->greeting('Halo ' . $notifiable->name . '!')
                    ->line('Periode survei "' . $this->questionnaire->title . '" telah berakhir.')
                    ->line('Ringkasan hasil:')
                    ->line('• Total responden: ' . $this->totalResponses)
                    ->line('• Periode: ' . $this->questionnaire->start_date->format('d M Y') . ' - ' . $this->questionnaire->end_date->format('d M Y'))
                    ->line('• Target responden: ' . ucfirst($this->questionnaire->target_respondent))
                    ->action('Lihat Laporan Lengkap', route('admin.reports.show', $this->questionnaire))
                    ->line('Terima kasih telah menggunakan Sistem Informasi Kepuasan Layanan!');
    }

    /**
     * Get the database representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'questionnaire_completed',
            'message' => 'Survei "' . $this->questionnaire->title . '" telah berakhir dengan ' . $this->totalResponses . ' responden',
            'questionnaire_id' => $this->questionnaire->id,
            'questionnaire_title' => $this->questionnaire->title,
            'total_responses' => $this->totalResponses,
            'end_date' => $this->questionnaire->end_date,
            'action_url' => route('admin.reports.show', $this->questionnaire)
        ];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'questionnaire_completed',
            'message' => 'Survei "' . $this->questionnaire->title . '" telah berakhir',
            'questionnaire_id' => $this->questionnaire->id,
            'total_responses' => $this->totalResponses,
        ];
    }
}
