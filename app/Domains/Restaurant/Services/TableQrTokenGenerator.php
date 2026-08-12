<?php

namespace App\Domains\Restaurant\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

class TableQrTokenGenerator
{
    public function generate(?int $length = null): string
    {
        return Str::random($length ?? (int) config('rms.qr.token_length', 48));
    }

    public function generateUnique(callable $persist): string
    {
        $lastException = null;

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $token = $this->generate();

            try {
                $persist($token);

                return $token;
            } catch (QueryException $e) {
                if ($e->getCode() === 23000) {
                    $lastException = $e;

                    continue;
                }

                throw $e;
            }
        }

        throw $lastException;
    }
}
