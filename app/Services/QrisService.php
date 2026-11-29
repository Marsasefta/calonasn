<?php

namespace App\Services;

class QrisService
{
    /**
     * Payload QRIS statis resmi CalonASN.id (GoPay Merchant).
     */
    private const STATIC_QRIS = '00020101021126610014COM.GO-JEK.WWW01189360091435982272930210G5982272930303UMI51440014ID.CO.QRIS.WWW0215ID10265204381480303UMI5204899953033605802ID5925CalonASN.id, Digital & Kr6006SLEMAN61055529562070703A0163042A28';

    /**
     * Konversi QRIS statis menjadi QRIS dinamis dengan nominal terkunci.
     */
    public static function generateDynamicPayload(int $amount): string
    {
        if ($amount <= 0) {
            return self::STATIC_QRIS;
        }

        // Hapus CRC lama (4 karakter terakhir setelah '6304')
        $withoutCrc = substr(self::STATIC_QRIS, 0, -4);

        // Ubah Point of Initiation Method dari statis (11) ke dinamis (12)
        $dynamicHeader = str_replace('000201010211', '000201010212', $withoutCrc);

        // Sisipkan Tag 54 (Transaction Amount) tepat sebelum Tag 58 (Country Code)
        $amountStr = (string) $amount;
        $tag54 = '54' . str_pad((string) strlen($amountStr), 2, '0', STR_PAD_LEFT) . $amountStr;
        $payloadBody = str_replace('5802ID', $tag54 . '5802ID', $dynamicHeader);

        return $payloadBody . self::crc16Ccitt($payloadBody);
    }

    /**
     * Hitung checksum CRC-16/CCITT-FALSE sesuai standar EMVCo QRIS.
     */
    public static function crc16Ccitt(string $data): string
    {
        $crc = 0xFFFF;
        $len = strlen($data);

        for ($i = 0; $i < $len; $i++) {
            $crc ^= (ord($data[$i]) << 8);
            for ($b = 0; $b < 8; $b++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return sprintf('%04X', $crc);
    }
}
