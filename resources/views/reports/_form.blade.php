{{-- PBI-18: field laporan, dipakai halaman buat & ubah. --}}
@php
    use App\Models\ModerasiKonten;
    use App\Models\Report;
    $invalid = fn ($f) => $errors->has($f) ? 'true' : 'false';
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div class="fld">
        <label for="r_type">Jenis konten</label>
        <select id="r_type" name="content_type" class="inp" required aria-invalid="{{ $invalid('content_type') }}" aria-describedby="r_type_err">
            <option value="" disabled @selected(! old('content_type', $report->content_type))>Pilih jenis</option>
            @foreach(ModerasiKonten::TYPES as $key => [$label])
                <option value="{{ $key }}" @selected(old('content_type', $report->content_type) === $key)>{{ $label }}</option>
            @endforeach
        </select>
        @error('content_type')<p class="err" id="r_type_err"><span class="msr">error</span><span>{{ $message }}</span></p>@enderror
    </div>
    <div class="fld">
        <label for="r_id">ID konten</label>
        <input id="r_id" name="content_id" type="number" min="1" inputmode="numeric" class="inp" required placeholder="Contoh: 12"
               value="{{ old('content_id', $report->content_id) }}" aria-invalid="{{ $invalid('content_id') }}" aria-describedby="r_id_hint r_id_err">
        <p class="text-[12px] text-on-surface-muted" id="r_id_hint">Angka di akhir alamat halaman konten, mis. /services/<b>12</b>.</p>
        @error('content_id')<p class="err" id="r_id_err"><span class="msr">error</span><span>{{ $message }}</span></p>@enderror
    </div>
</div>

<div class="fld">
    <label for="r_reason">Alasan</label>
    <select id="r_reason" name="reason" class="inp" required aria-invalid="{{ $invalid('reason') }}" aria-describedby="r_reason_err">
        <option value="" disabled @selected(! old('reason', $report->reason))>Pilih alasan</option>
        @foreach(Report::REASONS as $reason)
            <option value="{{ $reason }}" @selected(old('reason', $report->reason) === $reason)>{{ $reason }}</option>
        @endforeach
    </select>
    @error('reason')<p class="err" id="r_reason_err"><span class="msr">error</span><span>{{ $message }}</span></p>@enderror
</div>

<div class="fld">
    <label for="r_desc">Ceritakan masalahnya</label>
    <textarea id="r_desc" name="description" rows="5" minlength="10" maxlength="2000" class="inp" required
              placeholder="Contoh: Penyedia meminta pembayaran lewat transfer langsung di luar SKENA."
              aria-invalid="{{ $invalid('description') }}" aria-describedby="r_desc_err">{{ old('description', $report->description) }}</textarea>
    @error('description')<p class="err" id="r_desc_err"><span class="msr">error</span><span>{{ $message }}</span></p>@enderror
</div>
