<?php
// app/utils/Format.php

namespace App\Utils;

class Format
{
    public static function formatPrice(int $prix): string
    {
        return number_format($prix, 0, ',', ' ');
    }
}