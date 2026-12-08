@extends('panel.layout')

{{-- Blade escapes every value, so a log message or a description cannot inject markup. --}}
@section('content')
    <form method="post" action="{{ route('logout') }}">@csrf <button type="submit">Cerrar sesión</button></form>
    <h1>Panel de observabilidad</h1>

    <h2>Últimas 24 horas por sistema</h2>
    <div class="wrap"><table>
        <thead><tr><th>Sistema</th><th>Total</th><th>Éxitos</th><th>Fallos</th><th>Duplicados</th><th>Tiempo promedio</th></tr></thead>
        <tbody>
        @foreach ($summary as $row)
            <tr><td>{{ $row['sistema'] }}</td><td>{{ $row['total'] }}</td><td>{{ $row['exitos'] }}</td><td>{{ $row['fallos'] }}</td><td>{{ $row['duplicados'] }}</td><td>{{ $row['promedio'] }} ms</td></tr>
        @endforeach
        </tbody>
    </table></div>

    <h2>Últimos 50 fallos</h2>
    <div class="wrap"><table>
        <thead><tr><th>Fecha</th><th>Sistema</th><th>Operación</th><th>HTTP</th><th>Intentos</th><th>Error</th></tr></thead>
        <tbody>
        @forelse ($failures as $log)
            <tr><td>{{ $log->logged_at }}</td><td>{{ $log->system->contract() }}</td><td>{{ $log->operation }}</td><td>{{ $log->http_code ?? '-' }}</td><td>{{ $log->attempts }}</td><td>{{ $log->error }}</td></tr>
        @empty
            <tr><td colspan="6">Sin fallos registrados.</td></tr>
        @endforelse
        </tbody>
    </table></div>

    <h2>Propuestas pendientes de revisión</h2>
    <div class="wrap"><table>
        <thead><tr><th>Id</th><th>Artículo</th><th>Descripción</th><th>Producto propuesto</th><th>Existencias</th><th>Confianza</th><th>Justificación</th></tr></thead>
        <tbody>
        @forelse ($proposals as $p)
            <tr><td>{{ $p->id }}</td><td>{{ $p->item_code }}</td><td>{{ $p->item_description }}</td><td>{{ $p->product_name ?? 'ninguno' }}</td><td>{{ $p->legacy_stock }}</td><td>{{ number_format($p->confidence, 2) }}</td><td>{{ $p->justification }}</td></tr>
        @empty
            <tr><td colspan="7">No hay propuestas pendientes.</td></tr>
        @endforelse
        </tbody>
    </table></div>
@endsection
