<?php

namespace App\Enums;

/**
 * The two roles of the engine API (Capstone brief 4.3).
 * The value is what is stored in the users.role column.
 */
enum Role: string
{
    case Operator = 'operador';
    case Administrator = 'administrador';
}
