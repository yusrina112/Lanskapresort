<?php

namespace App\Contracts;

/**
 * Semua kode lain hanya bergantung pada interface ini, jadi pindah dari Baileys ke
 * WhatsApp Cloud API resmi cukup ganti satu binding (config services.whatsapp.driver).
 */
interface WhatsAppSender
{
    public function sendText(string $phone, string $text): bool;

    /** Template yang sudah disetujui Meta (wajib untuk pesan di luar jendela 24 jam di Cloud API). */
    public function sendTemplate(string $phone, string $template, array $params = [], string $lang = 'id'): bool;
}
