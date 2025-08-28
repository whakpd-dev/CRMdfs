@props([
    'rows' => [], // array of row associative arrays
    'totals' => null, // associative array same structure as row
])
<style>
    .analytics-table col.col-metric { width: 90px; }
</style>
<table class="table table-bordered analytics-table">
    <colgroup>
        <col>
        <col>
        <col class="col-metric">
        <col class="col-metric">
        <col class="col-metric">
        <col class="col-metric">
        <col class="col-metric">
        <col class="col-metric">
        <col class="col-metric">
        <col class="col-metric">
        <col class="col-metric">
        <col class="col-metric">
        <col class="col-metric">
        <col class="col-metric">
        <col class="col-metric">
        <col class="col-metric">
    </colgroup>
    <thead>
        <tr>
            <th rowspan="2">Исполнитель</th>
            <th rowspan="2" class="text-center">Всего задач</th>
            <th colspan="6" class="text-center">Выполнено задач</th>
            <th rowspan="2" colspan="2" class="text-center bg-primary-subtle">Открытые без проср.</th>
            <th rowspan="2" colspan="2" class="text-center bg-danger-subtle">Открытые с проср.</th>
            <th rowspan="2" colspan="2" class="text-center bg-danger-2-subtle">Отклонено</th>
            <th rowspan="2" colspan="2" class="text-center bg-warning-subtle">Ожидание после решения</th>
        </tr>
        <tr>
            <th colspan="2" class="text-center bg-success-subtle">В срок</th>
            <th colspan="2" class="text-center bg-warning-subtle">Просроч. до 1 дня</th>
            <th colspan="2" class="text-center bg-orange-subtle">Просроч. &gt; 1 дня</th>
        </tr>

    </thead>
    <tbody>
        @if ($totals)
            @include('components.analytics.row', ['row' => $totals])
        @endif
        @foreach ($rows as $row)
            @include('components.analytics.row', ['row' => $row])
        @endforeach

    </tbody>
</table>
