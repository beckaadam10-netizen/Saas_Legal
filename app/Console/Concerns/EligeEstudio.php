<?php

namespace App\Console\Concerns;

use App\Models\Estudio;
use App\Support\EstudioActual;

// Para comandos que trabajan sobre los datos de un estudio. Desde la web ya hay uno fijado;
// desde la consola hay que indicarlo con --estudio=<código>.
trait EligeEstudio
{
    protected function elegirEstudio(): bool
    {
        if (EstudioActual::get()) {
            return true;
        }

        $slug    = $this->option('estudio');
        $estudio = $slug ? Estudio::where('slug', $slug)->first() : null;

        if (! $estudio) {
            $this->error($slug ? "No existe el estudio \"{$slug}\"." : 'Indicá el estudio con --estudio=<código>.');
            $this->line('Estudios: ' . (Estudio::orderBy('slug')->pluck('slug')->implode(', ') ?: 'ninguno'));

            return false;
        }

        EstudioActual::establecer($estudio);

        return true;
    }
}
