<?php

namespace App\Console\Commands;

use App\Mail\RecordatorioDiario;
use App\Models\Estudio;
use App\Services\AgendaRecordatorios;
use App\Support\EstudioActual;
use App\Support\Recordatorio;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Throwable;

// Un solo correo por persona y por día, y solo los días en que algo está por pasar: si
// llegara todos los días con lo mismo, nadie lo leería.
//   - Cada abogado recibe lo suyo (al email de su ficha).
//   - Los administradores reciben todo lo del estudio.
class EnviarRecordatorios extends Command
{
    protected $signature = 'recordatorios:enviar {--dry-run : Solo mostrar a quién se le enviaría}';

    protected $description = 'Envía por correo las audiencias y los plazos próximos de cada estudio';

    // Días de anticipación en que se avisa (0 = el mismo día, -1 = venció ayer).
    private const AVISAR = [7, 3, 1, 0, -1];

    public function handle(AgendaRecordatorios $agenda): int
    {
        if (in_array(config('mail.default'), ['log', 'array'], true) && ! app()->runningUnitTests()) {
            $this->warn('El correo no está configurado (MAIL_MAILER=' . config('mail.default') . '): no le llega a nadie.');
        }

        $enviados = $fallidos = 0;

        foreach (Estudio::where('recordatorios_email', true)->orderBy('id')->get()->filter->habilitado() as $estudio) {
            EstudioActual::ejecutar($estudio, function () use ($estudio, $agenda, &$enviados, &$fallidos) {
                foreach ($this->destinatarios($agenda->todos()) as $email => [$nombre, $recordatorios]) {
                    if (! $this->correspondeAvisar($recordatorios)) {
                        continue;
                    }

                    $this->line("  {$estudio->nombre}: {$email} ({$recordatorios->count()})");

                    if ($this->option('dry-run')) {
                        continue;
                    }

                    // Si el comando corre dos veces el mismo día, no se repite.
                    $clave = 'recordatorio:' . $estudio->id . ':' . sha1($email) . ':' . today()->toDateString();
                    if (! Cache::add($clave, true, now()->addDays(2))) {
                        continue;
                    }

                    try {
                        Mail::to($email)->send(new RecordatorioDiario($estudio, $nombre, $recordatorios));
                        $enviados++;
                    } catch (Throwable $e) {
                        // Un correo que falla no frena a los demás, y se puede reintentar hoy.
                        Cache::forget($clave);
                        report($e);
                        $this->error("  No se pudo enviar a {$email}: {$e->getMessage()}");
                        $fallidos++;
                    }
                }
            });
        }

        $this->info("Recordatorios enviados: {$enviados}." . ($fallidos ? " Fallidos: {$fallidos}." : ''));

        return $fallidos ? self::FAILURE : self::SUCCESS;
    }

    // email => [nombre, recordatorios]
    private function destinatarios(Collection $todos): array
    {
        $destinatarios = [];

        foreach ($todos->filter(fn (Recordatorio $r) => $r->responsable?->activo && $r->responsable->email)
            ->groupBy(fn (Recordatorio $r) => mb_strtolower(trim($r->responsable->email))) as $email => $suyos) {
            $destinatarios[$email] = [$suyos->first()->responsable->nombre, $suyos->values()];
        }

        // Después, para que un abogado que además es administrador reciba todo, una sola vez.
        $administradores = EstudioActual::get()->personalActivo()
            ->whereHas('rol', fn ($q) => $q->where('nombre', 'Administrador'))
            ->get();

        foreach ($administradores as $admin) {
            $destinatarios[mb_strtolower($admin->email)] = [$admin->name, $todos];
        }

        return $destinatarios;
    }

    private function correspondeAvisar(Collection $recordatorios): bool
    {
        return $recordatorios->contains(
            fn (Recordatorio $r) => in_array($r->dias(), self::AVISAR, true)
                // Lo que sigue vencido se vuelve a recordar los lunes.
                || ($r->dias() < 0 && today()->isMonday())
        );
    }
}
