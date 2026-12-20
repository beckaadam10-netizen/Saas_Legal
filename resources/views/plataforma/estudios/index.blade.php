@extends('layouts.app')

@section('title', 'Estudios')
@section('header', 'Estudios')

@section('header-actions')
    <a href="{{ route('plataforma.estudios.create') }}" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
        <i class="fas fa-plus"></i> Nuevo estudio
    </a>
@endsection

@section('content')
<div class="bg-white rounded-xl shadow-sm overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
            <tr>
                <th class="px-4 py-3 text-left">Estudio</th>
                <th class="px-4 py-3 text-left">Página para sus clientes</th>
                <th class="px-4 py-3 text-right">Usuarios</th>
                <th class="px-4 py-3 text-right">Clientes</th>
                <th class="px-4 py-3 text-right">Expedientes</th>
                <th class="px-4 py-3 text-right">Trámites</th>
                <th class="px-4 py-3 text-center">Estado</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($estudios as $estudio)
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-3">
                    <p class="font-medium text-gray-800">{{ $estudio->nombre }}</p>
                    <p class="text-xs text-gray-400">Alta: {{ $estudio->created_at->format('d/m/Y') }}</p>
                </td>
                <td class="px-4 py-3">
                    <code class="text-xs text-gray-600">{{ route('portal.login', ['estudio' => $estudio->slug]) }}</code>
                </td>
                <td class="px-4 py-3 text-right"><span class="{{ $estudio->max_usuarios && $estudio->personal_activo_count >= $estudio->max_usuarios ? 'text-amber-700 font-semibold' : '' }}">{{ $estudio->personal_activo_count }}{{ $estudio->max_usuarios ? " / {$estudio->max_usuarios}" : '' }}</span></td>
                <td class="px-4 py-3 text-right">{{ $estudio->clientes_count }}</td>
                <td class="px-4 py-3 text-right">{{ $estudio->expedientes_count }}</td>
                <td class="px-4 py-3 text-right">{{ $estudio->tramites_count }}</td>
                <td class="px-4 py-3 text-center">
                    <span class="px-2 py-1 rounded-full text-xs font-medium {{ $estudio->activo ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                        {{ $estudio->activo ? 'Activo' : 'Suspendido' }}
                    </span>
                </td>
                <td class="px-4 py-3 text-right">
                    <a href="{{ route('plataforma.estudios.edit', $estudio) }}" title="Editar" class="text-gray-500 hover:text-brand-600"><i class="fas fa-pen"></i></a>
                </td>
            </tr>
            @empty
            <tr><td colspan="8" class="px-4 py-10 text-center text-gray-400">Todavía no hay estudios.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
