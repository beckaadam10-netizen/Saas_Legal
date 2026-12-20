@extends('layouts.app')

@section('title', 'Mensualidad')
@section('header', 'Mensualidad')

@section('content')
<div class="max-w-md bg-white rounded-xl shadow-sm p-6 space-y-4">
    <p class="text-sm text-gray-600 text-center">
        {{ $estudio->vence_el ? ($estudio->diasParaVencer() < 0 ? 'Venció el ' : 'Vence el ') . $estudio->vence_el->format('d/m/Y') . '.' : 'Tu estudio no tiene fecha de vencimiento.' }}
    </p>
    @include('partials.pagar-mensualidad')
</div>
@endsection
