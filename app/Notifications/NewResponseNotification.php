<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Respondent;
use App\Models\Questionnaire;

class NewResponseNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $respondent;
    protected $questionnaire;

    /**
     * Create a new notification instance.
     */
    public function __construct(Respondent $respondent, Questionnaire $questionnaire)
    {
        $this->respondent = $respondent;
        $this->questionnaire = $questionnaire;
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
                    ->subject('Respons Baru - ' . $this->questionnaire->title)
                    ->greeting('Halo ' . $notifiable->name . '!')
                    ->line('Ada respons baru untuk survei "' . $this->questionnaire->title . '"')
                    ->line('Detail responden:')
                    ->line('• Nama: ' . $this->respondent->name)
                    ->line('• Jenis: ' . ucfirst($this->respondent->respondent_type))
                    ->line('• NPM: ' . ($this->respondent->npm ?? '-'))
                    ->line('• Email: ' . ($this->respondent->email ?? '-'))
                    ->line('• Waktu: ' . $this->respondent->submitted_at->format('d M Y H:i:s'))
                    ->action('Lihat Detail Laporan', route('admin.reports.show', $this->questionnaire))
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
            'type' => 'new_response',
            'message' => 'Respons baru dari ' . $this->respondent->name . ' untuk survei "' . $this->questionnaire->title . '"',
            'questionnaire_id' => $this->questionnaire->id,
            'questionnaire_title' => $this->questionnaire->title,
            'respondent_id' => $this->respondent->id,
            'respondent_name' => $this->respondent->name,
            'respondent_type' => $this->respondent->respondent_type,
            'submitted_at' => $this->respondent->submitted_at,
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
            'type' => 'new_response',
            'message' => 'Respons baru dari ' . $this->respondent->name,
            'questionnaire_id' => $this->questionnaire->id,
            'respondent_id' => $this->respondent->id,
        ];
    }
}
