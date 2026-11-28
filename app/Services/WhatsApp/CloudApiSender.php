<?php

namespace App\Services\WhatsApp;

use App\Contracts\WhatsAppSender;
use Illuminate\Support\Facades\Http;

/** WhatsApp Cloud API resmi dari Meta. */
class CloudApiSender implements WhatsAppSender
{
    public function sendText(string $phone, string $text): bool
    {
        return $this->post([
            'messaging_product' => 'whatsapp',
            'to' => $phone,
            'type' => 'text',
            'text' => ['body' => $text, 'preview_url' => false],
        ]);
    }

    public function sendTemplate(string $phone, string $template, array $params = [], string $lang = 'id'): bool
    {
        return $this->post([
            'messaging_product' => 'whatsapp',
            'to' => $phone,
            'type' => 'template',
            'template' => [
                'name' => $template,
                'language' => ['code' => $lang],
                'components' => $params === [] ? [] : [[
                    'type' => 'body',
                    'parameters' => array_map(fn ($p) => ['type' => 'text', 'text' => (string) $p], array_values($params)),
                ]],
            ],
        ]);
    }

    private function post(array $payload): bool
    {
        $version = config('services.whatsapp.api_version', 'v22.0');
        $phoneId = config('services.whatsapp.phone_number_id');

        return Http::withToken((string) config('services.whatsapp.token'))
            ->acceptJson()
            ->post("https://graph.facebook.com/{$version}/{$phoneId}/messages", $payload)
            ->successful();
    }
}
