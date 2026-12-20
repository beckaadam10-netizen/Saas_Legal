<!DOCTYPE html>
<html lang="es">
<body style="margin:0;padding:24px;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#333;">
<div style="max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;">
    <div style="background:#6A0D25;color:#fff;padding:16px 24px;font-size:18px;font-weight:bold;">{{ $estudio->nombre }}</div>
    <div style="padding:24px;">
        <p style="margin:0 0 16px;">Hola, {{ $nombre }}. Esto es lo que viene en los próximos {{ \App\Services\AgendaRecordatorios::DIAS }} días:</p>
        @foreach($grupos as $grupo => $recordatorios)
        <h3 style="margin:20px 0 8px;font-size:15px;color:{{ $grupo === 'Vencidos' ? '#b91c1c' : '#6A0D25' }};">{{ $grupo }}</h3>
        @foreach($recordatorios as $r)
        <div style="border-left:3px solid {{ $grupo === 'Vencidos' ? '#b91c1c' : '#6A0D25' }};padding:6px 12px;margin-bottom:10px;">
            <a href="{{ $r->url }}" style="color:#333;font-weight:bold;text-decoration:none;">{{ $r->encabezado() }}</a><br>
            <span style="font-size:14px;">{{ $r->cuando() }}@if($r->detalle) · {{ $r->detalle }}@endif</span><br>
            <span style="font-size:13px;color:#6b7280;">{{ $r->caso }}@if($r->cliente) · {{ $r->cliente }}@endif @if($r->responsable) · {{ $r->responsable->nombre }}@endif</span>
        </div>
        @endforeach
        @endforeach
        <p style="margin:24px 0 0;"><a href="{{ route('recordatorios.index') }}" style="background:#6A0D25;color:#fff;padding:10px 16px;border-radius:6px;text-decoration:none;">Ver recordatorios</a></p>
        <p style="margin:24px 0 0;font-size:12px;color:#6b7280;">Este correo tiene información reservada del estudio. El administrador puede desactivarlo desde Recordatorios.</p>
    </div>
</div>
</body>
</html>
