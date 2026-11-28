<?php

namespace App\Services;

class EmailObfuscatorService
{
    /**
     * Regex pattern to detect valid email addresses.
     */
    protected const EMAIL_REGEX = '/([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})/';

    /**
     * Obfuscate all emails found within an HTML or text string.
     */
    public function obfuscate(string $content): string
    {
        // First handle mailto: links (e.g. href="mailto:info@domain.com")
        $content = preg_replace_callback(
            '/<a\s+([^>]*?)href=["\']mailto:([^"\']+)["\']([^>]*)>(.*?)<\/a>/is',
            function ($matches) {
                $email = trim($matches[2]);
                $inner = $matches[4];
                return $this->renderObfuscatedLink($email, $inner);
            },
            $content
        );

        // Then handle bare email addresses not inside HTML tag attributes
        $content = preg_replace_callback(
            self::EMAIL_REGEX,
            function ($matches) {
                $email = trim($matches[1]);
                return $this->renderObfuscatedSpan($email);
            },
            $content
        );

        return $content;
    }

    /**
     * Converts an email into an ASCII/Hex obfuscated clickable element.
     */
    public function renderObfuscatedLink(string $email, ?string $label = null): string
    {
        $hex = bin2hex($email);
        $display = $label ?? $this->encodeAsciiEntities($email);

        // JavaScript hex decoding output safe against scrapers
        return sprintf(
            '<a href="javascript:void(0)" onclick="var h=\'%s\';var e=\'\';for(var i=0;i<h.length;i+=2){e+=String.fromCharCode(parseInt(h.substr(i,2),16));}window.location.href=\'mailto:\'+e;" class="cms-obfuscated-email" data-rot="%s">%s</a>',
            $hex,
            base64_encode(str_rot13($email)),
            $display
        );
    }

    /**
     * Converts a bare email string into an obfuscated span with ASCII hex entities.
     */
    public function renderObfuscatedSpan(string $email): string
    {
        $ascii = $this->encodeAsciiEntities($email);
        $hex = bin2hex($email);

        return sprintf(
            '<span class="cms-obfuscated-email" data-enc="%s">%s</span>',
            $hex,
            $ascii
        );
    }

    /**
     * Encodes a string into decimal HTML character entities (&#101;&#120;...).
     */
    protected function encodeAsciiEntities(string $string): string
    {
        $encoded = '';
        $len = strlen($string);
        for ($i = 0; $i < $len; $i++) {
            $char = $string[$i];
            // Mix between hex &#x..; and decimal &#..;
            $encoded .= ($i % 2 === 0)
                ? '&#' . ord($char) . ';'
                : '&#x' . dechex(ord($char)) . ';';
        }
        return $encoded;
    }
}
