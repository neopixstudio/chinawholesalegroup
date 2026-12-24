<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends text messages through the gateway chosen in Admin → Settings → Login methods.
 *
 * Drivers: log (testing), bulksmsbd (BulkSMSBD.net), sslwireless (SSL Wireless SMS Plus), twilio.
 */
class Sms
{
    public const DRIVERS = [
        'log'         => 'Log only (testing, nothing is sent)',
        'bulksmsbd'   => 'BulkSMSBD',
        'sslwireless' => 'SSL Wireless (SMS Plus)',
        'twilio'      => 'Twilio',
    ];

    /** Bangladeshi mobile in any common form → 8801XXXXXXXXX, or null when it is not one. */
    public static function normalize(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if (preg_match('/^(?:88)?(01[3-9]\d{8})$/', $digits, $m)) {
            return '88' . $m[1];
        }

        return null;
    }

    /** 8801XXXXXXXXX → 01XXX-XXXXXX for display. */
    public static function display(?string $phone): string
    {
        $local = preg_replace('/^88/', '', (string) $phone);

        return strlen($local) === 11 ? substr($local, 0, 5) . '-' . substr($local, 5) : (string) $phone;
    }

    /** Twilio Account SIDs are "AC" plus 32 hex characters. */
    public static function validTwilioAccountSid(?string $sid): bool
    {
        return (bool) preg_match('/^AC[0-9a-f]{32}$/i', trim((string) $sid));
    }

    /**
     * What Twilio accepts as the sender: a Messaging Service SID (MG…), a number in
     * +E.164 form, or an alphanumeric sender ID (up to 11 letters/digits, at least one letter).
     */
    public static function validTwilioSender(?string $sender): bool
    {
        return (bool) self::twilioSender(trim((string) $sender));
    }

    /** @return array<string, string> the Messages API parameter for this sender, or [] when it is not valid */
    private static function twilioSender(string $sender): array
    {
        if (preg_match('/^MG[0-9a-f]{32}$/i', $sender)) {
            return ['MessagingServiceSid' => $sender];
        }
        if (preg_match('/^\+[1-9]\d{6,14}$/', $sender) || preg_match('/^(?=.*[A-Za-z])[A-Za-z0-9 ]{1,11}$/', $sender)) {
            return ['From' => $sender];
        }

        return [];
    }

    public static function driver(): string
    {
        return SystemSettings::get('sms_driver') ?: (app()->isProduction() ? '' : 'log');
    }

    public static function configured(): bool
    {
        return match (self::driver()) {
            'log'         => true,
            'bulksmsbd'   => filled(SystemSettings::get('sms_api_key')) && filled(SystemSettings::get('sms_sender_id')),
            'sslwireless' => filled(SystemSettings::get('sms_api_key')) && filled(SystemSettings::get('sms_sender_id')),
            'twilio'      => filled(SystemSettings::get('sms_api_key')) && self::validTwilioAccountSid(SystemSettings::get('sms_account_sid')) && self::validTwilioSender(SystemSettings::get('sms_sender_id')),
            default       => false,
        };
    }

    /**
     * @param  string  $to  normalised number (8801XXXXXXXXX)
     *
     * @throws \RuntimeException when the gateway refuses the message
     */
    public static function send(string $to, string $message): void
    {
        $key = (string) SystemSettings::get('sms_api_key');
        $sender = (string) SystemSettings::get('sms_sender_id');

        switch (self::driver()) {
            case 'log':
                Log::info("SMS to {$to}: {$message}");

                return;

            case 'bulksmsbd':
                $response = Http::timeout(15)->asForm()->post('https://bulksmsbd.net/api/smsapi', [
                    'api_key'  => $key,
                    'type'     => 'text',
                    'number'   => $to,
                    'senderid' => $sender,
                    'message'  => $message,
                ]);
                // Success is response_code 202; anything else carries an error_message.
                if ((int) $response->json('response_code') !== 202) {
                    throw new \RuntimeException('BulkSMSBD: ' . ($response->json('error_message') ?: $response->body()));
                }

                return;

            case 'sslwireless':
                $response = Http::timeout(15)->acceptJson()->post('https://smsplus.sslwireless.com/api/v3/send-sms', [
                    'api_token' => $key,
                    'sid'       => $sender,
                    'msisdn'    => $to,
                    'sms'       => $message,
                    'csms_id'   => substr(uniqid('', true), 0, 20),
                ]);
                if ($response->json('status') !== 'SUCCESS') {
                    throw new \RuntimeException('SSL Wireless: ' . ($response->json('error_message') ?: $response->body()));
                }

                return;

            case 'twilio':
                $sid = trim((string) SystemSettings::get('sms_account_sid'));
                $sender = trim($sender);
                $response = Http::timeout(15)->withBasicAuth($sid, $key)->asForm()
                    ->post('https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($sid) . '/Messages.json', [
                        'To'   => '+' . $to,
                        'Body' => $message,
                    ] + self::twilioSender($sender));
                if (! $response->successful()) {
                    $code = $response->json('code');
                    throw new \RuntimeException('Twilio' . ($code ? " error {$code}" : " ({$response->status()})") . ': '
                        . ($response->json('message') ?: $response->body()));
                }

                return;
        }

        throw new \RuntimeException('No SMS gateway is set up. Choose one in Admin → Settings → Login methods.');
    }
}
