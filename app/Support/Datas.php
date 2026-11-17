<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/** Datas no jeito das telas: "hoje, 09:12", "ontem, 14:30", "13/11, 09:12". */
class Datas
{
    public static function curta(?DateTimeInterface $data): string
    {
        if (! $data) {
            return '';
        }
        $data = Carbon::instance($data);

        return match (true) {
            $data->isToday() => 'hoje, '.$data->format('H:i'),
            $data->isYesterday() => 'ontem, '.$data->format('H:i'),
            $data->isTomorrow() => 'amanhã, '.$data->format('H:i'),
            $data->year === now()->year => $data->format('d/m, H:i'),
            default => $data->format('d/m/Y, H:i'),
        };
    }

    /** "há 5 minutos"; menos de um minuto vira "agora há pouco". */
    public static function relativa(?DateTimeInterface $data): string
    {
        if (! $data) {
            return '';
        }
        $data = Carbon::instance($data);

        return $data->diffInSeconds(now(), true) < 60 ? 'agora há pouco' : $data->diffForHumans();
    }

    /** Só a hora quando é hoje ("09:20"); senão, a forma curta. */
    public static function hora(?DateTimeInterface $data): string
    {
        return $data && Carbon::instance($data)->isToday() ? $data->format('H:i') : self::curta($data);
    }
}
