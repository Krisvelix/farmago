@extends('pharmacy.layouts.app')

@section('title', 'Riwayat Permintaan')

@section('content')
<div class="fg-page-head"><h1>Riwayat Permintaan</h1><p>Pantau dan tanggapi permintaan konfirmasi customer.</p></div>
<div class="d-flex flex-wrap gap-2 mb-4">
@foreach (['all' => 'Semua', 'pending' => 'Menunggu', 'available' => 'Tersedia', 'unavailable' => 'Tidak tersedia'] as $value => $label)
<a href="{{ route('pharmacy.requests', ['status' => $value]) }}" class="fg-chip {{ $status === $value ? 'active' : '' }}">{{ $label }} ({{ $counts[$value] }})</a>
@endforeach
</div>
@if ($requests->isEmpty())
<div class="fg-card fg-empty"><div class="ico"><i class="bi bi-chat-dots"></i></div><h3>Belum ada permintaan</h3></div>
@else
<div class="fg-card" style="overflow-x:auto"><table class="fg-table"><thead><tr><th>Waktu</th><th>Customer</th><th>Obat</th><th>Jumlah</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@foreach ($requests as $requestItem)
<tr><td>{{ $requestItem->created_at?->format('d/m/Y H:i') }}</td><td>{{ $requestItem->customer->name ?? '-' }}<br><small>{{ $requestItem->customer->email ?? '' }}</small></td><td>{{ $requestItem->medicine->name ?? 'Obat dihapus' }}<br><small>{{ $requestItem->note ?: '' }}</small></td><td>{{ $requestItem->quantity }} {{ $requestItem->medicine->unit ?? '' }}</td><td>{{ ucfirst($requestItem->status) }}<br><small>{{ $requestItem->response_note ?: '' }}</small></td><td>@if ($requestItem->status === 'pending')<form method="POST" action="{{ route('pharmacy.requests.respond', $requestItem) }}" class="d-flex gap-1">@csrf<input type="hidden" name="status" value="available"><button class="fg-btn-sm success">Ada</button></form><form method="POST" action="{{ route('pharmacy.requests.respond', $requestItem) }}" class="mt-1">@csrf<input type="hidden" name="status" value="unavailable"><input name="response_note" class="form-control form-control-sm mb-1" placeholder="Alasan"><button class="fg-btn-sm danger">Tidak ada</button></form>@endif</td></tr>
@endforeach
</tbody></table></div>
@if ($requests->hasPages())<div class="mt-3">{{ $requests->links('pagination::bootstrap-5') }}</div>@endif
@endif
@endsection
