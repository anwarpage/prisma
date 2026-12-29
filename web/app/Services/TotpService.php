<?php

namespace App\Services;

/**
 * Implementasi RFC 6238 TOTP & RFC 4648 Base32 murni PHP untuk Google Authenticator / Authy.
 * 100% offline, tanpa ketergantungan pihak ketiga maupun layanan eksternal.
 */
class TotpService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const RECOVERY_ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    public function generateSecret(int $bytes = 20): string
    {
        return $this->base32Encode(random_bytes(max(16, $bytes)));
    }

    public function currentCode(string $secret, ?int $timestamp = null, int $period = 30, int $digits = 6): string
    {
        $ts = $timestamp ?? time();
        $counter = (int) floor($ts / $period);

        return $this->hotp($secret, $counter, $digits);
    }

    public function verify(string $secret, string $code, int $window = 1, ?int $timestamp = null, int $period = 30, int $digits = 6): bool
    {
        $clean = preg_replace('/\D+/', '', $code) ?? '';
        if (strlen($clean) !== $digits) {
            return false;
        }

        $ts = $timestamp ?? time();
        $counter = (int) floor($ts / $period);

        for ($offset = -$window; $offset <= $window; $offset++) {
            $candidate = $this->hotp($secret, $counter + $offset, $digits);
            if (hash_equals($candidate, $clean)) {
                return true;
            }
        }

        return false;
    }

    public function provisioningUri(string $accountEmail, string $secret, string $issuer = 'PRISMA BPS Banjar'): string
    {
        $encodedIssuer = rawurlencode($issuer);
        $encodedLabel = rawurlencode($issuer.':'.$accountEmail);

        return sprintf(
            'otpauth://totp/%s?secret=%s&issuer=%s&algorithm=SHA1&digits=6&period=30',
            $encodedLabel,
            rawurlencode($secret),
            $encodedIssuer
        );
    }

    public function formatSecretForDisplay(string $secret): string
    {
        $clean = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $secret) ?? '');

        return trim(chunk_split($clean, 4, ' '));
    }

    /**
     * @return list<string>
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        $alphabetLen = strlen(self::RECOVERY_ALPHABET);

        for ($i = 0; $i < $count; $i++) {
            $partA = '';
            $partB = '';
            for ($j = 0; $j < 4; $j++) {
                $partA .= self::RECOVERY_ALPHABET[random_int(0, $alphabetLen - 1)];
                $partB .= self::RECOVERY_ALPHABET[random_int(0, $alphabetLen - 1)];
            }
            $codes[] = $partA.'-'.$partB;
        }

        return $codes;
    }

    public function normalizeRecoveryCode(string $code): string
    {
        $alnum = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $code) ?? '');
        if (strlen($alnum) === 8) {
            return substr($alnum, 0, 4).'-'.substr($alnum, 4, 4);
        }

        return strtoupper(trim($code));
    }

    private function hotp(string $secret, int $counter, int $digits): string
    {
        $key = $this->base32Decode($secret);
        $binaryCounter = pack('N*', 0).pack('N*', $counter);
        if (PHP_INT_SIZE >= 8) {
            $high = ($counter >> 32) & 0xFFFFFFFF;
            $low = $counter & 0xFFFFFFFF;
            $binaryCounter = pack('NN', $high, $low);
        }

        $hash = hash_hmac('sha1', $binaryCounter, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        );

        $mod = 10 ** $digits;

        return str_pad((string) ($truncated % $mod), $digits, '0', STR_PAD_LEFT);
    }

    private function base32Encode(string $data): string
    {
        $output = '';
        $buffer = 0;
        $bitsLeft = 0;
        $length = strlen($data);

        for ($i = 0; $i < $length; $i++) {
            $buffer = ($buffer << 8) | ord($data[$i]);
            $bitsLeft += 8;
            while ($bitsLeft >= 5) {
                $bitsLeft -= 5;
                $output .= self::BASE32_ALPHABET[($buffer >> $bitsLeft) & 31];
            }
        }

        if ($bitsLeft > 0) {
            $output .= self::BASE32_ALPHABET[($buffer << (5 - $bitsLeft)) & 31];
        }

        return $output;
    }

    private function base32Decode(string $encoded): string
    {
        $clean = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $encoded) ?? '');
        $output = '';
        $buffer = 0;
        $bitsLeft = 0;
        $length = strlen($clean);

        for ($i = 0; $i < $length; $i++) {
            $pos = strpos(self::BASE32_ALPHABET, $clean[$i]);
            if ($pos === false) {
                continue;
            }
            $buffer = ($buffer << 5) | $pos;
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $output;
    }
}
