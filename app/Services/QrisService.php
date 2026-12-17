<?php

namespace App\Services;

class QrisService
{
    /**
     * Urai payload QRIS standar EMVCo (Tag-Length-Value) menjadi array asosiatif terurut.
     * Mengembalikan null jika format bukan EMVCo QRIS yang sah.
     *
     * @param string|null $raw
     * @return array<string, string>|null
     */
    public static function parseTlv(?string $raw): ?array
    {
        if (! $raw) {
            return null;
        }

        $raw = trim($raw);
        $lenTotal = strlen($raw);
        if ($lenTotal < 20) {
            return null;
        }

        $pos = 0;
        $tags = [];

        while ($pos + 4 <= $lenTotal) {
            $tag = substr($raw, $pos, 2);
            $lenStr = substr($raw, $pos + 2, 2);

            if (! ctype_digit($lenStr)) {
                return null;
            }

            $valLen = (int) $lenStr;
            if ($pos + 4 + $valLen > $lenTotal) {
                return null;
            }

            $val = substr($raw, $pos + 4, $valLen);
            $tags[$tag] = $val;
            $pos += 4 + $valLen;

            // Tag 63 adalah penutup CRC-16
            if ($tag === '63') {
                break;
            }
        }

        // Validasi minimal tag wajib EMVCo QRIS (00 = Payload Format Indicator, 58 = Country Code)
        if (! isset($tags['00']) || ! isset($tags['58'])) {
            return null;
        }

        return $tags;
    }

    /**
     * Ekstrak Nama Merchant resmi dari Tag 59 pada string QRIS.
     */
    public static function extractMerchantName(?string $raw): ?string
    {
        $tags = static::parseTlv($raw);
        if (! $tags || empty($tags['59'])) {
            return null;
        }

        return trim($tags['59']);
    }

    /**
     * Ubah QRIS Statis menjadi QRIS Nominal Terkunci Otomatis (Tag 01=12, Tag 54=nominal, Tag 63=CRC16 baru).
     */
    public static function generateDynamic(?string $staticPayload, int $amount): ?string
    {
        if ($amount <= 0) {
            return null;
        }

        $tags = static::parseTlv($staticPayload);
        if (! $tags) {
            return null;
        }

        // Hapus CRC lama & nominal lama
        unset($tags['63'], $tags['54']);

        // Pastikan Tag 01 disetel ke '12' (Dynamic QR)
        $tags['01'] = '12';

        // Susun ulang urutan tag sesuai standar EMVCo (00, 01, ..., 53, 54 [Nominal], 58, 59, 60, ..., 62)
        $ordered = [];
        $ordered['00'] = $tags['00'];
        $ordered['01'] = '12';
        unset($tags['00'], $tags['01']);

        $amountInserted = false;
        foreach ($tags as $tag => $val) {
            if (! $amountInserted && strcmp($tag, '54') > 0) {
                $ordered['54'] = (string) $amount;
                $amountInserted = true;
            }
            $ordered[$tag] = $val;
        }

        if (! $amountInserted) {
            $ordered['54'] = (string) $amount;
        }

        // Rangkai string TLV baru
        $body = '';
        foreach ($ordered as $tag => $val) {
            $len = sprintf('%02d', strlen($val));
            $body .= $tag . $len . $val;
        }

        // Tambahkan header Tag 63 panjang 04 lalu hitung CRC-16/CCITT-FALSE
        $bodyWithCrcHeader = $body . '6304';
        $crc = static::crc16Ccitt($bodyWithCrcHeader);

        return $bodyWithCrcHeader . $crc;
    }

    /**
     * Hitung checksum CRC-16/CCITT-FALSE (polinomial 0x1021, nilai awal 0xFFFF).
     */
    public static function crc16Ccitt(string $data): string
    {
        $crc = 0xFFFF;
        $length = strlen($data);

        for ($i = 0; $i < $length; $i++) {
            $crc ^= (ord($data[$i]) << 8);
            for ($bit = 0; $bit < 8; $bit++) {
                if (($crc & 0x8000) !== 0) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return strtoupper(sprintf('%04X', $crc));
    }
}
