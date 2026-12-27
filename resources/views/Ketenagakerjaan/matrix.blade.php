<section class="tk-panel"><h2>{{ $heading }}</h2><small>{{ $caption }}</small><div class="tk-scroll"><table>
<thead><tr><th>{{ $axis }}</th>@foreach($columns as $col)<th>{{ $col }}</th>@endforeach</tr></thead>
<tbody>@forelse($matrix as $name=>$cells)
<tr><td>{{ $name }}</td>@foreach($columns as $col)
@php($n = $cells->get($col,0))
<td class="tk-cell" style="--heat:{{ $n/max(1,$matrix->max(fn($row)=>$row->get($col,0))) }}">{{ $n }}</td>
@endforeach</tr>
@empty <tr><td>Belum ada data.</td></tr>@endforelse</tbody></table></div></section>
