<?php

namespace App\Enums;

enum AssetCategory: string
{
    case Character = 'character';
    case Background = 'background';
    case Prop = 'prop';
    case Bubble = 'bubble';
    case Effect = 'effect';

    public function label(): string
    {
        return match ($this) {
            self::Character => 'Character',
            self::Background => 'Background',
            self::Prop => 'Prop',
            self::Bubble => 'Bubble',
            self::Effect => 'Effect',
        };
    }
}
