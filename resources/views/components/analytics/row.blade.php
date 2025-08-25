@props([
    'row', // keys: assignee, total, on_time_qty/pct, overdue1_qty/pct, overdue_gt1_qty/pct, open_ok_qty/pct, open_overdue_qty/pct, rejected_qty/pct, waiting_after_resolution_qty/pct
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
    <td class="text-center bg-danger-2-subtle">{{ $row['rejected_qty'] }}</td>
    <td class="text-center bg-danger-2-subtle">{{ $row['rejected_pct'] }}%</td>
    <td class="text-center bg-warning-subtle">{{ $row['waiting_after_resolution_qty'] }}</td>
    <td class="text-center bg-warning-subtle">{{ $row['waiting_after_resolution_pct'] }}%</td>
</tr>
