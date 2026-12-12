@props([
    'report',
    'userHasOpenFlag' => false,
])

@php
    $canFlag = auth()->check()
        && (int) auth()->id() !== (int) $report->user_id
        && in_array($report->status, [\App\Enums\ReportStatus::PUBLISHED, \App\Enums\ReportStatus::RESOLVED], true);
@endphp

@if ($canFlag)
    <section class="mt-4 pt-3" style="border-top: 1px dashed #e8dec2;" aria-labelledby="judul-flag">
        @if ($userHasOpenFlag)
            <p class="lost-page-intro mb-0" role="status">
                <strong>Laporan Mencurigakan Terkirim:</strong> Anda telah menandai laporan ini untuk ditinjau oleh admin.
            </p>
        @else
            <details @if ($errors->has('reason') || $errors->has('details') || $errors->has('flag')) open @endif>
                <summary id="judul-flag" class="lost-text-link" style="cursor: pointer; list-style: none;">
                    ⚠ Laporkan konten ini sebagai mencurigakan
                </summary>

                <form action="{{ route('reports.flags.store', $report) }}" method="POST" class="lost-report-form mt-3">
                    @csrf

                    <div class="lost-field">
                        <label for="flag-reason">Alasan <span aria-hidden="true">*</span></label>
                        <select class="lost-control" id="flag-reason" name="reason" required>
                            <option value="">Pilih alasan</option>
                            @foreach (\App\Models\ReportFlag::reasonOptions() as $key => $label)
                                <option value="{{ $key }}" @selected(old('reason') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('reason')
                            <span class="lost-field__error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="lost-field">
                        <label for="flag-details">Keterangan Tambahan (Opsional)</label>
                        <textarea
                            class="lost-control lost-control--textarea"
                            id="flag-details"
                            name="details"
                            rows="2"
                            maxlength="1000"
                            placeholder="Jelaskan secara singkat mengapa laporan ini mencurigakan..."
                        >{{ old('details') }}</textarea>
                        @error('details')
                            <span class="lost-field__error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="lost-form-actions">
                        <button type="submit" class="lost-button lost-button--light" style="border-color: #f0c3bd; color: #8b332c;">
                            Kirim Laporan Mencurigakan
                        </button>
                    </div>
                </form>
            </details>
        @endif
    </section>
@endif
