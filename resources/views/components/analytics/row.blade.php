@props([
    'row', // associative array with keys: assignee, total, on_time_qty, on_time_pct, overdue1_qty, overdue1_pct, overdue_gt1_qty, overdue_gt1_pct, open_ok_qty, open_ok_pct, open_overdue_qty, open_overdue_pct
])
<tr>
    <td>{{ $row['assignee'] }}</td>
    <td class="text-center">{{ $row['total'] }}</td>
    <td class="text-center bg-success-subtle">{{ $row['on_time_qty'] }}</td>
    <td class="text-center bg-success-subtle">{{ $row['on_time_pct'] }}%</td>
    <td class="text-center bg-warning-subtle">{{ $row['overdue1_qty'] }}</td>
    <td class="text-center bg-warning-subtle">{{ $row['overdue1_pct'] }}%</td>
    <td class="text-center bg-orange-subtle">{{ $row['overdue_gt1_qty'] }}</td>
    <td class="text-center bg-orange-subtle">{{ $row['overdue_gt1_pct'] }}%</td>
    <td class="text-center bg-primary-subtle">{{ $row['open_ok_qty'] }}</td>
    <td class="text-center bg-primary-subtle">{{ $row['open_ok_pct'] }}%</td>
    <td class="text-center bg-danger-subtle">{{ $row['open_overdue_qty'] }}</td>
    <td class="text-center bg-danger-subtle">{{ $row['open_overdue_pct'] }}%</td>
</tr>
