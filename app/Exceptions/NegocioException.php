<?php

namespace App\Exceptions;

use DomainException;

/** Error de una regla del negocio. El mensaje se muestra tal cual al usuario. */
class NegocioException extends DomainException
{
}
