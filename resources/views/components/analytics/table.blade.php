@props([
    'rows' => [], // array of row associative arrays
    'totals' => null, // associative array same structure as row
])
<table class="table table-bordered">
    <thead>
        <tr>
            <th rowspan="2">Исполнитель</th>
            <th rowspan="2" class="text-center">Всего задач</th>
            <th colspan="2" class="text-center bg-success-subtle">В срок</th>
            <th colspan="2" class="text-center bg-warning-subtle">Просроч. до 1 дня</th>
            <th colspan="2" class="text-center bg-orange-subtle">Просроч. &gt; 1 дня</th>
            <th colspan="2" class="text-center bg-primary-subtle">Открытые без проср.</th>
            <th colspan="2" class="text-center bg-danger-subtle">Открытые с проср.</th>
        </tr>
        <tr>
            {{-- Qty / % columns --}}
            <th class="text-center bg-success-subtle">Кол-во</th>
            <th class="text-center bg-success-subtle">%</th>
            <th class="text-center bg-warning-subtle">Кол-во</th>
            <th class="text-center bg-warning-subtle">%</th>
            <th class="text-center bg-orange-subtle">Кол-во</th>
            <th class="text-center bg-orange-subtle">%</th>
            <th class="text-center bg-primary-subtle">Кол-во</th>
            <th class="text-center bg-primary-subtle">%</th>
            <th class="text-center bg-danger-subtle">Кол-во</th>
            <th class="text-center bg-danger-subtle">%</th>
        </tr>
    </thead>
    <tbody>
        @foreach($rows as $row)
            @include('components.analytics.row', ['row' => $row])
        @endforeach
        @if($totals)
            @include('components.analytics.row', ['row' => $totals])
        @endif
    </tbody>
</table>
