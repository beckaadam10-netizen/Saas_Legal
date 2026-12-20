<?php

namespace App\Validation;

use App\Models\Estudio;
use App\Support\EstudioActual;
use Illuminate\Validation\DatabasePresenceVerifier;

// Las reglas "exists:" y "unique:" consultan la base sin pasar por los modelos, así que el
// filtro por estudio no las alcanza. Acá se lo agrega a todas de una vez: sin esto se podría
// mandar el id de un cliente de otro estudio y la validación lo daría por bueno.
class VerificadorPorEstudio extends DatabasePresenceVerifier
{
    public function getCount($collection, $column, $value, $excludeId = null, $idColumn = null, array $extra = [])
    {
        // El email con el que se entra es único en todo el sistema, no por estudio.
        if ($collection === 'users' && $column === 'email') {
            return parent::getCount($collection, $column, $value, $excludeId, $idColumn, $extra);
        }

        return parent::getCount($collection, $column, $value, $excludeId, $idColumn, $this->conEstudio($collection, $extra));
    }

    public function getMultiCount($collection, $column, array $values, array $extra = [])
    {
        return parent::getMultiCount($collection, $column, $values, $this->conEstudio($collection, $extra));
    }

    private function conEstudio(string $tabla, array $extra): array
    {
        if (in_array($tabla, Estudio::TABLAS, true)) {
            // Sin estudio activo no coincide con ninguna fila.
            $extra['estudio_id'] = (string) (EstudioActual::id() ?? 0);
        }

        return $extra;
    }
}
