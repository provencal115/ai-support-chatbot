<?php

declare(strict_types=1);

namespace App\Services;

interface AiProviderInterface
{
    public function isConfigured(): bool;

    /**
     * @param list<array{role:string,content:string}> $input
     * @return array{ok:bool,content:string,error_code:?string,public_message:?string}
     */
    public function complete(array $input, string $instructions): array;
}
