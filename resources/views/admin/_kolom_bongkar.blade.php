{{-- Kolom jam bongkar, umur dan ALB (tiba → bongkar), dan status akhir. Dipakai di tabel Monitoring dan Rekap. --}}
@use('App\Support\Format')
@if ($p->bongkar_at)
    <td>{{ $p->bongkar_at->format('H.i') }}</td>
    <td>{{ Format::angka($p->umur_jam) }} → <b>{{ Format::angka($p->umur_bongkar_jam) }} jam</b></td>
    <td>{{ Format::angka($p->alb, 2) }} → <b>{{ Format::angka($p->alb_bongkar, 2) }}%</b></td>
@else
    <td><span class="redup">belum</span></td>
    <td>{{ Format::angka($p->umur_jam) }} jam <span class="redup kecil">(saat tiba)</span></td>
    <td>{{ Format::angka($p->alb, 2) }}% <span class="redup kecil">(saat tiba)</span></td>
@endif
<td><span class="{{ Format::chip($p->statusMutuAkhir()) }}">{{ $p->statusMutuAkhir() }}</span></td>
