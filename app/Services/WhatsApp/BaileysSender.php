<?php

namespace App\Services\WhatsApp;

use App\Contracts\WhatsAppSender;
use Illuminate\Support\Facades\Http;

/**
 * Mengirim lewat gateway Node.js kecil milik sendiri yang menjalankan Baileys
 * (POST {baileys_url}/send  body: {to, text}). Tidak resmi: ada risiko nomor diblokir WhatsApp.
 */
class BaileysSender implements WhatsAppSender
{
    public function sendText(string $phone, string $text): bool
    {
        return Http::withHeaders(['X-Api-Key' => (string) config('services.whatsapp.baileys_key')])
            ->acceptJson()
            ->post(rtrim((string) config('services.whatsapp.baileys_url'), '/').'/send', ['to' => $phone, 'text' => $text])
            ->successful();
    }

    /** Baileys tidak mengenal template; kirim isinya sebagai teks biasa. */
    public function sendTemplate(string $phone, string $template, array $params = [], string $lang = 'id'): bool
    {
        return $this->sendText($phone, implode("\n", array_map('strval', $params)));
    }
}
