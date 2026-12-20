<?php

namespace App\Enums;

enum VerificationDocumentType: string
{
    case CnicFront = 'cnic_front';
    case CnicBack = 'cnic_back';
    case Selfie = 'selfie';
    case Certificate = 'certificate';
    case Other = 'other';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
