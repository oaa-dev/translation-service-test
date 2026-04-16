<?php

declare(strict_types=1);

namespace App\Services\Contracts;

interface LocaleServiceInterface extends CrudInterface
{
    /**
     * Undocumented function
     *
     * @return void
     */
    public function getActiveLocales();

    /**
     * Undocumented function
     *
     * @return void
     */
    public function getByCode(string $code);
}
