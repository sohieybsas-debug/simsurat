<?php
namespace App\Notifications;


use Illuminate\Notifications\Notification;


class RevisiDisposisiNotification extends Notification
{
    protected $disposisi;

    public function __construct($disposisi)
    {
        $this->disposisi = $disposisi;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'disposisi_id' => $this->disposisi->id,
            'message' => 'Surat direvisi oleh pimpinan',
        ];
    }

    
}
