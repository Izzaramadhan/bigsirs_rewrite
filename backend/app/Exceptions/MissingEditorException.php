<?php

namespace App\Exceptions;

use RuntimeException;

final class MissingEditorException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Tidak ada user yang tercatat sebagai pengubah data. Login dulu, atau gunakan Editor::actAs() di command/job/seeder.');
    }
}
