<?php

namespace SandTrap;

use GuzzleHttp\Client;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

class SandTrapTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $token,
        private readonly string $baseUrl,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $payload = [
            'from_address' => $this->getFromAddress($email),
            'from_name' => $this->getFromName($email),
            'to_addresses' => $this->mapAddresses($email->getTo()),
            'cc_addresses' => $this->mapAddresses($email->getCc()),
            'bcc_addresses' => $this->mapAddresses($email->getBcc()),
            'subject' => $email->getSubject() ?? '(no subject)',
            'html_body' => $email->getHtmlBody(),
            'text_body' => $email->getTextBody(),
            'headers' => $this->extractHeaders($email),
            'attachments' => $this->extractAttachments($email),
        ];

        $client = new Client();
        $url = rtrim($this->baseUrl, '/') . '/api/inbox/' . $this->token . '/messages';

        $client->post($url, [
            'json' => $payload,
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
            'timeout' => 10,
        ]);
    }

    public function __toString(): string
    {
        return 'sandtrap';
    }

    private function getFromAddress(Email $email): string
    {
        $from = $email->getFrom();

        return count($from) > 0 ? $from[0]->getAddress() : 'unknown@localhost';
    }

    private function getFromName(Email $email): ?string
    {
        $from = $email->getFrom();

        return count($from) > 0 ? $from[0]->getName() : null;
    }

    private function mapAddresses(array $addresses): array
    {
        return array_map(fn(Address $addr) => $addr->getAddress(), $addresses);
    }

    private function extractHeaders(Email $email): array
    {
        $headers = [];
        foreach ($email->getHeaders()->all() as $header) {
            $headers[$header->getName()] = $header->getBodyAsString();
        }

        return $headers;
    }

    private function extractAttachments(Email $email): array
    {
        $attachments = [];
        foreach ($email->getAttachments() as $attachment) {
            $attachments[] = [
                'filename' => $attachment->getFilename() ?? 'unnamed',
                'mime_type' => $attachment->getContentType() ?? 'application/octet-stream',
                'content' => base64_encode($attachment->getBody()),
            ];
        }

        return $attachments;
    }
}
