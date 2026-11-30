<?php

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QrisGenerator
{
    /**
     * Build an EMVCo-compliant dynamic QRIS payload with the specified IDR nominal.
     */
    public function buildPayload(int $amount, string $orderCode, string $productCode = ''): string
    {
        $merchantAccount = $this->tlv('00', 'ID.CO.QRIS.WWW')
            .$this->tlv('01', '9360091430000000001')
            .$this->tlv('02', 'ID1020000000001')
            .$this->tlv('03', 'UMI');

        $nationalMerchant = $this->tlv('00', 'ID.CO.QRIS.WWW')
            .$this->tlv('02', 'ID1020000000001')
            .$this->tlv('03', 'UMI');

        $additionalData = $this->tlv('01', substr($orderCode, 0, 25));
        if ($productCode !== '') {
            $additionalData .= $this->tlv('05', substr($productCode, 0, 25));
        }

        $payloadWithoutCrc = $this->tlv('00', '01')
            .$this->tlv('01', '12')
            .$this->tlv('26', $merchantAccount)
            .$this->tlv('51', $nationalMerchant)
            .$this->tlv('52', '5999')
            .$this->tlv('53', '360')
            .$this->tlv('54', (string) $amount)
            .$this->tlv('58', 'ID')
            .$this->tlv('59', 'Voucher Murah')
            .$this->tlv('60', 'Jakarta')
            .$this->tlv('61', '10110')
            .$this->tlv('62', $additionalData)
            .'6304';

        return $payloadWithoutCrc.$this->crc16Ccitt($payloadWithoutCrc);
    }

    /**
     * Render a QRIS payload string into a base64 SVG data URI.
     */
    public function renderSvgDataUri(string $payload): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'eccLevel' => EccLevel::M,
            'quietzoneSize' => 2,
            'outputBase64' => true,
            'drawLightModules' => false,
            'svgAddXmlHeader' => true,
        ]);

        return (new QRCode($options))->render($payload);
    }

    /**
     * Extract the transaction amount (Tag 54) from a QRIS payload if present.
     */
    public function parseAmount(string $payload): ?int
    {
        $offset = 0;
        $length = strlen($payload);

        while ($offset + 4 <= $length) {
            $tag = substr($payload, $offset, 2);
            $len = (int) substr($payload, $offset + 2, 2);
            $value = substr($payload, $offset + 4, $len);

            if ($tag === '54') {
                return (int) $value;
            }

            $offset += 4 + $len;
        }

        return null;
    }

    /**
     * Format a single EMVCo Tag-Length-Value segment.
     */
    private function tlv(string $tag, string $value): string
    {
        $length = str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT);

        return $tag.$length.$value;
    }

    /**
     * Compute CRC-16/CCITT-FALSE checksum as a 4-character uppercase hex string.
     */
    private function crc16Ccitt(string $input): string
    {
        $crc = 0xFFFF;
        $length = strlen($input);

        for ($i = 0; $i < $length; $i++) {
            $crc ^= ord($input[$i]) << 8;

            for ($bit = 0; $bit < 8; $bit++) {
                if (($crc & 0x8000) !== 0) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}
