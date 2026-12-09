<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Etiket Obat - Resep {{ $prescription->prescription_number }}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; font-size: 11px; color: #0f172a; padding: 20px; background-color: #f1f5f9; }
        .no-print { max-width: 800px; margin: 0 auto 20px auto; display: flex; justify-content: space-between; align-items: center; }
        .etiket-container { display: flex; flex-wrap: wrap; gap: 16px; max-width: 800px; margin: 0 auto; }
        
        /* Standard Thermal Label Sticker (approx 7.5cm x 5cm) */
        .etiket-card {
            width: 280px;
            padding: 10px;
            border-radius: 6px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            position: relative;
        }

        /* Etiket Putih: Obat Dalam / Oral */
        .etiket-putih {
            background-color: #ffffff;
            border: 2px solid #0284c7;
        }
        .etiket-putih .header {
            border-bottom: 1.5px solid #0284c7;
            padding-bottom: 4px;
            margin-bottom: 6px;
            text-align: center;
        }
        .etiket-putih .title { font-weight: bold; font-size: 11px; text-transform: uppercase; color: #0369a1; }
        .etiket-putih .type-tag { font-size: 9px; font-weight: bold; color: #0369a1; text-transform: uppercase; }

        /* Etiket Biru: Obat Luar / Salep / Tetes */
        .etiket-biru {
            background-color: #f0f9ff;
            border: 2px solid #2563eb;
        }
        .etiket-biru .header {
            border-bottom: 1.5px solid #2563eb;
            padding-bottom: 4px;
            margin-bottom: 6px;
            text-align: center;
        }
        .etiket-biru .title { font-weight: bold; font-size: 11px; text-transform: uppercase; color: #1d4ed8; }
        .etiket-biru .type-tag { font-size: 9px; font-weight: bold; color: #dc2626; text-transform: uppercase; background-color: #fee2e2; padding: 1px 4px; border-radius: 2px; }

        .meta-row { display: flex; justify-content: space-between; margin-bottom: 3px; font-size: 10px; }
        .patient-name { font-size: 12px; font-weight: bold; margin: 5px 0; border-bottom: 1px dashed #cbd5e1; padding-bottom: 4px; }
        .instruction-box { background-color: #ffffff; border: 1px solid #cbd5e1; padding: 6px; border-radius: 4px; margin: 6px 0; text-align: center; font-weight: bold; font-size: 12px; }
        .timing-grid { display: flex; justify-content: space-around; margin: 4px 0; font-size: 9px; }
        .timing-item { border: 1px solid #cbd5e1; padding: 2px 5px; border-radius: 3px; }
        .footer { font-size: 8px; text-align: center; color: #64748b; margin-top: 6px; border-top: 1px solid #e2e8f0; padding-top: 4px; }

        @media print {
            body { background-color: #ffffff; padding: 0; }
            .no-print { display: none; }
            .etiket-container { gap: 8px; }
            .etiket-card { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <div>
            <h2 style="margin: 0; font-size: 16px;">Pratinjau Cetak Etiket Resep</h2>
            <div style="font-size: 12px; color: #64748b;">No. Resep: <strong>{{ $prescription->prescription_number }}</strong> | Pasien: <strong>{{ $prescription->patient_name }}</strong></div>
        </div>
        <div>
            <button onclick="window.print()" style="padding: 8px 18px; background-color: #0f172a; color: white; border: none; border-radius: 6px; font-weight: bold; cursor: pointer;">
                Cetak Semua Etiket (Print)
            </button>
        </div>
    </div>

    <div class="etiket-container">
        @foreach($prescription->items as $item)
            @php
                $notesStr = (string) ($item->notes ?? '');
                $isExternal = false;
                if (str_contains($notesStr, 'Etiket: Biru')) {
                    $isExternal = true;
                } elseif (str_contains($notesStr, 'Etiket: Putih')) {
                    $isExternal = false;
                } else {
                    $dosageLower = strtolower($item->product->dosage_form ?? '');
                    if (str_contains($dosageLower, 'salep') || str_contains($dosageLower, 'krim') || str_contains($dosageLower, 'tetes') || str_contains($dosageLower, 'gel') || str_contains($dosageLower, 'injeksi')) {
                        $isExternal = true;
                    }
                }
                $needShake = str_contains($notesStr, 'Kocok dahulu');
            @endphp

            <div class="etiket-card {{ $isExternal ? 'etiket-biru' : 'etiket-putih' }}" id="etiket-{{ $item->id }}">
                <div class="header">
                    <div class="title">{{ $branch?->name ?? 'APOTEK HUTAMA' }}</div>
                    <div style="font-size: 8px; color: #475569;">{{ $branch?->address ?? 'Jl. Pemuda No. 45' }} | Telp: {{ $branch?->phone ?? '-' }}</div>
                    <div style="font-size: 8px; color: #475569;">SIA: {{ $branch?->sia_number ?? 'SIA-3308-2024' }} | SIPA: {{ $pharmacist?->sipa_number ?? '503/SIPA/2024' }}</div>
                    <div class="type-tag" style="margin-top: 3px;">
                        {{ $isExternal ? 'OBAT LUAR - TIDAK BOLEH DITELAN' : 'OBAT DALAM (ORAL)' }}
                    </div>
                </div>

                <div class="meta-row">
                    <span>No: <strong>{{ $prescription->prescription_number }}</strong></span>
                    <span>Tgl: {{ date('d/m/Y') }}</span>
                </div>

                <div class="patient-name">
                    Pasien: {{ $prescription->patient_name }}
                    @if($prescription->patient_age) ({{ $prescription->patient_age }} Thn) @endif
                </div>

                <div style="font-size: 11px; font-weight: 600; color: #0f172a; margin-bottom: 2px;">
                    {{ $item->product?->name ?? '-' }} ({{ $item->quantity_prescribed }} {{ $item->product?->baseUnit?->code ?? 'PCS' }})
                </div>

                <div class="instruction-box">
                    {{ $item->dosage_instructions }}
                    @if($needShake)
                        <div style="margin-top: 3px; font-size: 9px; color: #b45309; text-transform: uppercase;">&#9888; KOCOK DAHULU SEBELUM DIPAKAI</div>
                    @endif
                </div>

                <div class="timing-grid">
                    <span class="timing-item">[ ] Pagi</span>
                    <span class="timing-item">[ ] Siang</span>
                    <span class="timing-item">[ ] Sore</span>
                    <span class="timing-item">[ ] Malam</span>
                </div>

                <div class="footer">
                    Apoteker: {{ $pharmacist?->name ?? 'apt. Rina Rahmawati, S.Farm' }}<br>
                    Semoga Lekas Sembuh
                </div>
            </div>
        @endforeach
    </div>
</body>
</html>
