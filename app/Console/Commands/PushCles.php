<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

/** Génère la paire de clés VAPID des notifications push, à copier dans le .env (une seule fois par serveur). */
class PushCles extends Command
{
    protected $signature = 'push:cles';
    protected $description = 'Génère les clés VAPID des notifications push (à ajouter au .env)';

    public function handle(): int
    {
        if (config('services.webpush.public')) {
            $this->warn('Des clés VAPID sont déjà configurées. Les remplacer désabonnerait tous les appareils : rien n\'a été changé.');
            return self::SUCCESS;
        }
        $k = VAPID::createVapidKeys();
        $this->info('Ajoutez ces lignes au fichier .env, puis lancez : php artisan config:cache');
        $this->line('VAPID_PUBLIC_KEY='.$k['publicKey']);
        $this->line('VAPID_PRIVATE_KEY='.$k['privateKey']);
        $this->line('VAPID_SUBJECT=mailto:'.(config('mail.from.address') ?: 'admin@'.parse_url(config('app.url'), PHP_URL_HOST)));
        return self::SUCCESS;
    }
}
