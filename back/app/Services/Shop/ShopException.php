<?php

namespace App\Services\Shop;

use Symfony\Component\HttpKernel\Exception\HttpException;

/** Ошибка магазина: код строкой (bad_phone, out_of_stock…) + HTTP-статус. */
class ShopException extends HttpException
{
    public function __construct(public string $codeName, int $status = 400)
    {
        parent::__construct($status, $codeName);
    }
}
