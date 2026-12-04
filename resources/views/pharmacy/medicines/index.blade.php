@extends('pharmacy.layouts.app')

@section('title', 'Data Obat')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div class="fg-page-head mb-0">
            <h1>Data Obat, Stok & Harga</h1>
            <p>Kelola katalog obat serta perbarui harga, jumlah stok, dan status ketersediaan di {{ $pharmacy->pharmacy_name }}.</p>
        </div>
        <a href="{{ route('pharmacy.medicines.create') }}" class="fg-btn" style="width: auto;">
            <i class="bi bi-plus-lg"></i> Tambah Obat Baru
        </a>
    </div>

    {{-- Toolbar Pencarian, Filter Status Stok & Kategori --}}
    <div class="fg-card fg-card-pad mb-4">
        <form action="{{ route('pharmacy.medicines.index') }}" method="GET" class="d-flex flex-column gap-3">
            <input type="hidden" name="filter" value="{{ $filter }}">
            <input type="hidden" name="category" value="{{ $category }}">

            <div class="fg-search light">
                <i class="bi bi-search lead-ico"></i>
                <input type="search" name="q" placeholder="Cari nama, kategori, atau deskripsi obat..." value="{{ $q }}" autocomplete="off">
                @if ($q !== '')
                    <a href="{{ route('pharmacy.medicines.index', ['category' => $category, 'filter' => $filter]) }}" class="clear show" title="Hapus pencarian">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
                <button type="submit" class="go">
                    <span>Cari</span><i class="bi bi-arrow-right"></i>
                </button>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="small fg-muted fw-bold me-1">Status:</span>
                <a href="{{ route('pharmacy.medicines.index', ['q' => $q, 'category' => $category, 'filter' => 'all']) }}"
                   class="fg-chip {{ $filter === 'all' ? 'active' : '' }}">
                    Semua
                </a>
                <a href="{{ route('pharmacy.medicines.index', ['q' => $q, 'category' => $category, 'filter' => 'available']) }}"
                   class="fg-chip {{ $filter === 'available' ? 'active' : '' }}">
                    Tersedia
                </a>
                <a href="{{ route('pharmacy.medicines.index', ['q' => $q, 'category' => $category, 'filter' => 'unavailable']) }}"
                   class="fg-chip {{ $filter === 'unavailable' ? 'active' : '' }}">
                    Tidak Tersedia
                </a>
                <a href="{{ route('pharmacy.medicines.index', ['q' => $q, 'category' => $category, 'filter' => 'low_stock']) }}"
                   class="fg-chip {{ $filter === 'low_stock' ? 'active' : '' }}">
                    Menipis (&le; 10)
                </a>
                <a href="{{ route('pharmacy.medicines.index', ['q' => $q, 'category' => $category, 'filter' => 'out_of_stock']) }}"
                   class="fg-chip {{ $filter === 'out_of_stock' ? 'active' : '' }}">
                    Habis (0)
                </a>
            </div>

            @if ($categories->isNotEmpty())
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="small fg-muted fw-bold me-1">Kategori:</span>
                    <a href="{{ route('pharmacy.medicines.index', ['q' => $q, 'filter' => $filter]) }}"
                       class="fg-chip {{ $category === '' ? 'active' : '' }}">
                        Semua
                    </a>
                    @foreach ($categories as $cat)
                        <a href="{{ route('pharmacy.medicines.index', ['q' => $q, 'category' => $cat, 'filter' => $filter]) }}"
                           class="fg-chip {{ $category === $cat ? 'active' : '' }}">
                            {{ $cat }}
                        </a>
                    @endforeach
                </div>
            @endif
        </form>
    </div>

    {{-- Tabel Katalog & Stok Obat --}}
    @if ($medicines->isEmpty())
        <div class="fg-card fg-empty">
            <div class="ico"><i class="bi bi-capsule"></i></div>
            <h3>Tidak ada obat ditemukan</h3>
            <p>Silakan sesuaikan kata kunci pencarian, filter, atau tambahkan obat baru ke apotek Anda.</p>
            @if ($q !== '' || $category !== '' || $filter !== 'all')
                <a href="{{ route('pharmacy.medicines.index') }}" class="fg-btn-sm outline">Reset Filter</a>
            @else
                <a href="{{ route('pharmacy.medicines.create') }}" class="fg-btn" style="width: auto;"><i class="bi bi-plus-lg"></i> Tambah Obat</a>
            @endif
        </div>
    @else
        <div class="fg-card" style="overflow: hidden;">
            <div class="table-responsive">
                <table class="fg-table">
                    <thead>
                        <tr>
                            <th style="width: 45px;">No</th>
                            <th style="min-width: 210px;">Informasi Obat</th>
                            <th style="min-width: 165px;">Harga Satuan</th>
                            <th style="min-width: 145px;">Stok</th>
                            <th style="min-width: 130px;">Ketersediaan</th>
                            <th class="text-end" style="min-width: 245px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($medicines as $index => $medicine)
                            @php
                                $formId = 'stock-form-' . $medicine->id;
                            @endphp
                            <tr>
                                <td class="fg-muted fw-semibold">{{ $medicines->firstItem() + $index }}</td>
                                <td>
                                    <a href="{{ route('pharmacy.medicines.show', $medicine) }}" class="fw-bold text-dark text-decoration-none d-block">
                                        {{ $medicine->name }}
                                    </a>
                                    <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                        <span class="fg-tag neutral">{{ $medicine->category ?? 'Umum' }}</span>
                                        <span class="small fg-muted">/ {{ $medicine->unit }}</span>
                                    </div>
                                    @if ($medicine->description)
                                        <div class="small fg-muted mt-1" style="max-width: 260px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                            {{ $medicine->description }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" name="price" form="{{ $formId }}" class="form-control"
                                               value="{{ $medicine->price }}" min="0" step="100" required>
                                    </div>
                                </td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="stock" form="{{ $formId }}" class="form-control"
                                               value="{{ $medicine->stock }}" min="0" required>
                                        <span class="input-group-text">{{ $medicine->unit }}</span>
                                    </div>
                                    @if ($medicine->stock <= 0)
                                        <span class="fg-pill out mt-1">Habis</span>
                                    @elseif ($medicine->stock <= 10)
                                        <span class="fg-pill low mt-1">Menipis</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                                        <input class="form-check-input" type="checkbox" role="switch"
                                               id="avail-{{ $medicine->id }}" name="is_available" value="1"
                                               form="{{ $formId }}" {{ $medicine->is_available ? 'checked' : '' }}
                                               style="cursor: pointer;">
                                        <label class="small fw-semibold {{ $medicine->is_available ? 'text-success' : 'fg-muted' }}"
                                               for="avail-{{ $medicine->id }}" style="cursor: pointer;">
                                            {{ $medicine->is_available ? 'Tersedia' : 'Tidak Tersedia' }}
                                        </label>
                                    </div>
                                </td>
                                <td class="text-end">
                                    <form id="{{ $formId }}" action="{{ route('pharmacy.stock.update', $medicine) }}" method="POST" class="d-none">
                                        @csrf
                                        @method('PUT')
                                    </form>
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                        <button type="submit" form="{{ $formId }}" class="fg-btn-sm success" title="Simpan harga, stok & ketersediaan">
                                            <i class="bi bi-save"></i> Simpan
                                        </button>
                                        <a href="{{ route('pharmacy.medicines.show', $medicine) }}" class="fg-btn-sm outline" title="Lihat detail">
                                            <i class="bi bi-eye"></i> Detail
                                        </a>
                                        <a href="{{ route('pharmacy.medicines.edit', $medicine) }}" class="fg-btn-sm outline" title="Edit data lengkap">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                        <form action="{{ route('pharmacy.medicines.destroy', $medicine) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm({{ Js::from("Hapus obat {$medicine->name}? Tindakan ini tidak dapat dibatalkan.") }})">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="fg-btn-sm danger" title="Hapus obat">
                                                <i class="bi bi-trash"></i> Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if ($medicines->hasPages())
            <div class="mt-3">
                {{ $medicines->links('pagination::bootstrap-5') }}
            </div>
        @endif
    @endif
@endsection
