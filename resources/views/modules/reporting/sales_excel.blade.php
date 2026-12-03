<?php echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<?mso-application progid="Excel.Sheet"?>' . "\n"; ?>
@php
    $branchName = $branch?->name ?? 'Apotek Hutama';
    $branchAddress = $branch?->address ?? '';
    $cashTotal = (float) ($paymentBreakdown->get('cash')?->total_amount ?? 0);
    $qrisTotal = (float) ($paymentBreakdown->get('qris')?->total_amount ?? 0);
    $otherTotal = max(0, $totalSales - $cashTotal - $qrisTotal);
    $periodeStr = $startDate === $endDate
        ? \Carbon\Carbon::parse($startDate)->format('d/m/Y')
        : \Carbon\Carbon::parse($startDate)->format('d/m/Y') . ' s/d ' . \Carbon\Carbon::parse($endDate)->format('d/m/Y');
    $xml = fn($val) => htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
@endphp
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:o="urn:schemas-microsoft-com:office:office"
 xmlns:x="urn:schemas-microsoft-com:office:excel"
 xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
 <Styles>
  <Style ss:ID="Default" ss:Name="Normal">
   <Alignment ss:Vertical="Center"/>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Color="#0F172A"/>
  </Style>
  <Style ss:ID="Title">
   <Font ss:FontName="Calibri" ss:Size="15" ss:Bold="1" ss:Color="#0F172A"/>
  </Style>
  <Style ss:ID="Branch">
   <Font ss:FontName="Calibri" ss:Size="12" ss:Bold="1" ss:Color="#047857"/>
  </Style>
  <Style ss:ID="Subtitle">
   <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#475569"/>
  </Style>
  <Style ss:ID="SectionTitle">
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#0F172A"/>
  </Style>
  <Style ss:ID="ThLeft">
   <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10.5" ss:Bold="1" ss:Color="#FFFFFF"/>
   <Interior ss:Color="#1E293B" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="ThCenter">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10.5" ss:Bold="1" ss:Color="#FFFFFF"/>
   <Interior ss:Color="#1E293B" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="ThRight">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10.5" ss:Bold="1" ss:Color="#FFFFFF"/>
   <Interior ss:Color="#1E293B" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="TdLeft">
   <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
   </Borders>
  </Style>
  <Style ss:ID="TdCenter">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
   </Borders>
  </Style>
  <Style ss:ID="TdRight">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1"/>
  </Style>
  <Style ss:ID="TdRp">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
   </Borders>
   <NumberFormat ss:Format="#,##0"/>
  </Style>
  <Style ss:ID="TdQty">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1"/>
   <NumberFormat ss:Format="#,##0"/>
  </Style>
  <Style ss:ID="TotalLabel">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#0F172A"/>
   <Interior ss:Color="#F1F5F9" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="TotalRp">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#0F172A"/>
   <Interior ss:Color="#F1F5F9" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0"/>
  </Style>
  <Style ss:ID="HighlightLabel">
   <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#059669"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#059669"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#059669"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#059669"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#065F46"/>
   <Interior ss:Color="#ECFDF5" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="HighlightRp">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#059669"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#059669"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#059669"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#059669"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="11.5" ss:Bold="1" ss:Color="#065F46"/>
   <Interior ss:Color="#ECFDF5" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0"/>
  </Style>
 </Styles>

 <!-- SHEET 1: REKAP PENJUALAN -->
 <Worksheet ss:Name="Rekap Penjualan">
  <Table>
   <Column ss:Width="40"/>
   <Column ss:Width="145"/>
   <Column ss:Width="125"/>
   <Column ss:Width="150"/>
   <Column ss:Width="150"/>
   <Column ss:Width="100"/>
   <Column ss:Width="135"/>

   <Row ss:Height="24">
    <Cell ss:MergeAcross="6" ss:StyleID="Title"><Data ss:Type="String">LAPORAN REKAPITULASI PENJUALAN</Data></Cell>
   </Row>
   <Row ss:Height="20">
    <Cell ss:MergeAcross="6" ss:StyleID="Branch"><Data ss:Type="String">{!! $xml(strtoupper($branchName)) !!}</Data></Cell>
   </Row>
   @if($branchAddress)
   <Row ss:Height="18">
    <Cell ss:MergeAcross="6" ss:StyleID="Subtitle"><Data ss:Type="String">{!! $xml($branchAddress) !!}</Data></Cell>
   </Row>
   @endif
   <Row ss:Height="18">
    <Cell ss:MergeAcross="6" ss:StyleID="Subtitle"><Data ss:Type="String">Periode: {!! $xml($periodeStr) !!} | Dicetak: {{ now()->format('d/m/Y H:i') }} WIB</Data></Cell>
   </Row>
   <Row ss:Height="12"/>

   <!-- I. RINGKASAN OMZET -->
   <Row ss:Height="22">
    <Cell ss:MergeAcross="3" ss:StyleID="ThLeft"><Data ss:Type="String">I. RINGKASAN OMZET &amp; METODE PEMBAYARAN</Data></Cell>
   </Row>
   <Row ss:Height="20">
    <Cell ss:MergeAcross="1" ss:StyleID="TdLeft"><Data ss:Type="String">Total Transaksi Selesai</Data></Cell>
    <Cell ss:MergeAcross="1" ss:StyleID="TdRight"><Data ss:Type="String">{{ $totalTransactions }} Transaksi</Data></Cell>
   </Row>
   <Row ss:Height="20">
    <Cell ss:MergeAcross="1" ss:StyleID="TdLeft"><Data ss:Type="String">Pembayaran Tunai (Cash)</Data></Cell>
    <Cell ss:MergeAcross="1" ss:StyleID="TdRp"><Data ss:Type="Number">{{ $cashTotal }}</Data></Cell>
   </Row>
   <Row ss:Height="20">
    <Cell ss:MergeAcross="1" ss:StyleID="TdLeft"><Data ss:Type="String">Pembayaran QRIS</Data></Cell>
    <Cell ss:MergeAcross="1" ss:StyleID="TdRp"><Data ss:Type="Number">{{ $qrisTotal }}</Data></Cell>
   </Row>
   <Row ss:Height="20">
    <Cell ss:MergeAcross="1" ss:StyleID="TdLeft"><Data ss:Type="String">Transfer / Debit / Lainnya</Data></Cell>
    <Cell ss:MergeAcross="1" ss:StyleID="TdRp"><Data ss:Type="Number">{{ $otherTotal }}</Data></Cell>
   </Row>
   <Row ss:Height="22">
    <Cell ss:MergeAcross="1" ss:StyleID="HighlightLabel"><Data ss:Type="String">TOTAL OMZET PENJUALAN (Rp)</Data></Cell>
    <Cell ss:MergeAcross="1" ss:StyleID="HighlightRp"><Data ss:Type="Number">{{ $totalSales }}</Data></Cell>
   </Row>
   <Row ss:Height="14"/>

   <!-- II. RINCIAN TRANSAKSI -->
   <Row ss:Height="20">
    <Cell ss:MergeAcross="6" ss:StyleID="SectionTitle"><Data ss:Type="String">II. RINCIAN TRANSAKSI PENJUALAN</Data></Cell>
   </Row>
   <Row ss:Height="22">
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">No</Data></Cell>
    <Cell ss:StyleID="ThLeft"><Data ss:Type="String">No. Struk</Data></Cell>
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">Tanggal &amp; Jam</Data></Cell>
    <Cell ss:StyleID="ThLeft"><Data ss:Type="String">Staff / Kasir</Data></Cell>
    <Cell ss:StyleID="ThLeft"><Data ss:Type="String">Pelanggan</Data></Cell>
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">Metode Bayar</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">Total (Rp)</Data></Cell>
   </Row>
   @forelse($salesList as $idx => $sale)
   <Row ss:Height="19">
    <Cell ss:StyleID="TdCenter"><Data ss:Type="Number">{{ $idx + 1 }}</Data></Cell>
    <Cell ss:StyleID="TdLeft"><Data ss:Type="String">{!! $xml($sale->invoice_number) !!}</Data></Cell>
    <Cell ss:StyleID="TdCenter"><Data ss:Type="String">{{ \Carbon\Carbon::parse($sale->sale_date)->format('d/m/Y H:i') }}</Data></Cell>
    <Cell ss:StyleID="TdLeft"><Data ss:Type="String">{!! $xml($sale->staff_name ?: ($sale->cashierShift?->staff_name ?: ($sale->cashier?->name ?? '-'))) !!}</Data></Cell>
    <Cell ss:StyleID="TdLeft"><Data ss:Type="String">{!! $xml($sale->customer?->name ?? 'Umum / Pasien') !!}</Data></Cell>
    <Cell ss:StyleID="TdCenter"><Data ss:Type="String">{!! $xml(strtoupper($sale->payment_method)) !!}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ (float) $sale->grand_total }}</Data></Cell>
   </Row>
   @empty
   <Row ss:Height="22">
    <Cell ss:MergeAcross="6" ss:StyleID="TdCenter"><Data ss:Type="String">Tidak ada transaksi pada periode ini.</Data></Cell>
   </Row>
   @endforelse
   @if($salesList->isNotEmpty())
   <Row ss:Height="22">
    <Cell ss:MergeAcross="5" ss:StyleID="TotalLabel"><Data ss:Type="String">GRAND TOTAL TRANSAKSI ({{ $salesList->count() }} Struk)</Data></Cell>
    <Cell ss:StyleID="TotalRp"><Data ss:Type="Number">{{ (float) $salesList->sum('grand_total') }}</Data></Cell>
   </Row>
   @endif
  </Table>
 </Worksheet>

 <!-- SHEET 2: 10 PRODUK TERLARIS -->
 <Worksheet ss:Name="10 Produk Terlaris">
  <Table>
   <Column ss:Width="40"/>
   <Column ss:Width="260"/>
   <Column ss:Width="100"/>
   <Column ss:Width="90"/>
   <Column ss:Width="145"/>

   <Row ss:Height="24">
    <Cell ss:MergeAcross="4" ss:StyleID="Title"><Data ss:Type="String">10 PRODUK TERLARIS</Data></Cell>
   </Row>
   <Row ss:Height="20">
    <Cell ss:MergeAcross="4" ss:StyleID="Branch"><Data ss:Type="String">{!! $xml(strtoupper($branchName)) !!}</Data></Cell>
   </Row>
   <Row ss:Height="18">
    <Cell ss:MergeAcross="4" ss:StyleID="Subtitle"><Data ss:Type="String">Periode: {!! $xml($periodeStr) !!}</Data></Cell>
   </Row>
   <Row ss:Height="12"/>

   <Row ss:Height="22">
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">No</Data></Cell>
    <Cell ss:StyleID="ThLeft"><Data ss:Type="String">Nama Produk Obat</Data></Cell>
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">Qty Terjual</Data></Cell>
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">Satuan</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">Total Omzet (Rp)</Data></Cell>
   </Row>
   @forelse($topProducts as $idx => $tp)
   <Row ss:Height="19">
    <Cell ss:StyleID="TdCenter"><Data ss:Type="Number">{{ $idx + 1 }}</Data></Cell>
    <Cell ss:StyleID="TdLeft"><Data ss:Type="String">{!! $xml($tp->product?->name ?? 'Produk') !!}</Data></Cell>
    <Cell ss:StyleID="TdQty"><Data ss:Type="Number">{{ (float) $tp->total_qty }}</Data></Cell>
    <Cell ss:StyleID="TdCenter"><Data ss:Type="String">{!! $xml($tp->product?->baseUnit?->code ?? '-') !!}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ (float) $tp->total_revenue }}</Data></Cell>
   </Row>
   @empty
   <Row ss:Height="22">
    <Cell ss:MergeAcross="4" ss:StyleID="TdCenter"><Data ss:Type="String">Belum ada produk terjual pada periode ini.</Data></Cell>
   </Row>
   @endforelse
   @if($topProducts->isNotEmpty())
   <Row ss:Height="22">
    <Cell ss:MergeAcross="3" ss:StyleID="TotalLabel"><Data ss:Type="String">TOTAL OMZET 10 PRODUK TERLARIS</Data></Cell>
    <Cell ss:StyleID="TotalRp"><Data ss:Type="Number">{{ (float) $topProducts->sum('total_revenue') }}</Data></Cell>
   </Row>
   @endif
  </Table>
 </Worksheet>

 <!-- SHEET 3: REKAP PENJUALAN PER STAFF -->
 <Worksheet ss:Name="Rekap Per Staff">
  <Table>
   <Column ss:Width="40"/>
   <Column ss:Width="170"/>
   <Column ss:Width="110"/>
   <Column ss:Width="65"/>
   <Column ss:Width="75"/>
   <Column ss:Width="115"/>
   <Column ss:Width="115"/>
   <Column ss:Width="115"/>
   <Column ss:Width="105"/>
   <Column ss:Width="105"/>
   <Column ss:Width="130"/>
   <Column ss:Width="85"/>
   <Column ss:Width="120"/>
   <Column ss:Width="130"/>
   <Column ss:Width="120"/>

   <Row ss:Height="24">
    <Cell ss:MergeAcross="14" ss:StyleID="Title"><Data ss:Type="String">REKAP PENJUALAN PER STAFF</Data></Cell>
   </Row>
   <Row ss:Height="20">
    <Cell ss:MergeAcross="14" ss:StyleID="Branch"><Data ss:Type="String">{!! $xml(strtoupper($branchName)) !!}</Data></Cell>
   </Row>
   <Row ss:Height="18">
    <Cell ss:MergeAcross="14" ss:StyleID="Subtitle"><Data ss:Type="String">Periode: {!! $xml($periodeStr) !!}</Data></Cell>
   </Row>
   <Row ss:Height="12"/>

   <Row ss:Height="22">
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">No</Data></Cell>
    <Cell ss:StyleID="ThLeft"><Data ss:Type="String">Nama Staff</Data></Cell>
    <Cell ss:StyleID="ThLeft"><Data ss:Type="String">Shift</Data></Cell>
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">Nota</Data></Cell>
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">Qty Item</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">Tunai (Rp)</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">QRIS (Rp)</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">Lainnya (Rp)</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">Diskon (Rp)</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">Retur (Rp)</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">Omzet Bersih (Rp)</Data></Cell>
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">Kontribusi (%)</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">HPP (Rp)</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">Margin / Laba (Rp)</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">Avg / Nota (Rp)</Data></Cell>
   </Row>
   @forelse($staffBreakdown as $idx => $row)
   <Row ss:Height="19">
    <Cell ss:StyleID="TdCenter"><Data ss:Type="Number">{{ $idx + 1 }}</Data></Cell>
    <Cell ss:StyleID="TdLeft"><Data ss:Type="String">{!! $xml($row->staff_name) !!}</Data></Cell>
    <Cell ss:StyleID="TdLeft"><Data ss:Type="String">{!! $xml($row->shifts_label ?? '-') !!}</Data></Cell>
    <Cell ss:StyleID="TdCenter"><Data ss:Type="Number">{{ (int) $row->tx_count }}</Data></Cell>
    <Cell ss:StyleID="TdQty"><Data ss:Type="Number">{{ (float) $row->item_qty }}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ (float) $row->cash_amount }}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ (float) ($row->qris_amount ?? 0) }}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ (float) ($row->other_amount ?? 0) }}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ (float) ($row->discount_total ?? 0) }}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ (float) ($row->return_total ?? 0) }}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ (float) $row->omzet }}</Data></Cell>
    <Cell ss:StyleID="TdCenter"><Data ss:Type="Number">{{ (float) ($row->share_pct ?? 0) }}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ ($isCostLocked ?? false) ? 0 : (float) $row->hpp }}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ ($isCostLocked ?? false) ? 0 : (float) $row->margin }}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ (float) $row->avg_basket }}</Data></Cell>
   </Row>
   @empty
   <Row ss:Height="22">
    <Cell ss:MergeAcross="14" ss:StyleID="TdCenter"><Data ss:Type="String">Belum ada data penjualan per staff pada periode ini.</Data></Cell>
   </Row>
   @endforelse
   @if($staffBreakdown->isNotEmpty())
   <Row ss:Height="22">
    <Cell ss:MergeAcross="9" ss:StyleID="TotalLabel"><Data ss:Type="String">TOTAL SEMUA STAFF ({{ $staffBreakdown->count() }} Staff)</Data></Cell>
    <Cell ss:StyleID="TotalRp"><Data ss:Type="Number">{{ (float) $staffBreakdown->sum('omzet') }}</Data></Cell>
    <Cell ss:StyleID="TdCenter"><Data ss:Type="Number">100</Data></Cell>
    <Cell ss:StyleID="TotalRp"><Data ss:Type="Number">{{ ($isCostLocked ?? false) ? 0 : (float) $staffBreakdown->sum('hpp') }}</Data></Cell>
    <Cell ss:StyleID="TotalRp"><Data ss:Type="Number">{{ ($isCostLocked ?? false) ? 0 : (float) $staffBreakdown->sum('margin') }}</Data></Cell>
    <Cell ss:StyleID="TdCenter"><Data ss:Type="String">-</Data></Cell>
   </Row>
   @endif
  </Table>
 </Worksheet>

 <!-- SHEET 4: HARIAN PER STAFF -->
 <Worksheet ss:Name="Harian Per Staff">
  <Table>
   <Column ss:Width="40"/>
   <Column ss:Width="95"/>
   <Column ss:Width="170"/>
   <Column ss:Width="70"/>
   <Column ss:Width="80"/>
   <Column ss:Width="135"/>
   <Column ss:Width="125"/>
   <Column ss:Width="135"/>

   <Row ss:Height="24">
    <Cell ss:MergeAcross="7" ss:StyleID="Title"><Data ss:Type="String">RINCIAN HARIAN PENJUALAN PER STAFF</Data></Cell>
   </Row>
   <Row ss:Height="20">
    <Cell ss:MergeAcross="7" ss:StyleID="Branch"><Data ss:Type="String">{!! $xml(strtoupper($branchName)) !!}</Data></Cell>
   </Row>
   <Row ss:Height="18">
    <Cell ss:MergeAcross="7" ss:StyleID="Subtitle"><Data ss:Type="String">Periode: {!! $xml($periodeStr) !!}</Data></Cell>
   </Row>
   <Row ss:Height="12"/>

   <Row ss:Height="22">
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">No</Data></Cell>
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">Tanggal</Data></Cell>
    <Cell ss:StyleID="ThLeft"><Data ss:Type="String">Nama Staff</Data></Cell>
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">Nota</Data></Cell>
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">Qty Item</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">Omzet (Rp)</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">HPP (Rp)</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">Margin / Laba (Rp)</Data></Cell>
   </Row>
   @forelse(($staffDailyBreakdown ?? collect()) as $idx => $dRow)
   <Row ss:Height="19">
    <Cell ss:StyleID="TdCenter"><Data ss:Type="Number">{{ $idx + 1 }}</Data></Cell>
    <Cell ss:StyleID="TdCenter"><Data ss:Type="String">{{ \Carbon\Carbon::parse($dRow->date)->format('d/m/Y') }}</Data></Cell>
    <Cell ss:StyleID="TdLeft"><Data ss:Type="String">{!! $xml($dRow->staff_name) !!}</Data></Cell>
    <Cell ss:StyleID="TdCenter"><Data ss:Type="Number">{{ (int) $dRow->tx_count }}</Data></Cell>
    <Cell ss:StyleID="TdQty"><Data ss:Type="Number">{{ (float) $dRow->item_qty }}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ (float) $dRow->omzet }}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ ($isCostLocked ?? false) ? 0 : (float) $dRow->hpp }}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ ($isCostLocked ?? false) ? 0 : (float) $dRow->margin }}</Data></Cell>
   </Row>
   @empty
   <Row ss:Height="22">
    <Cell ss:MergeAcross="7" ss:StyleID="TdCenter"><Data ss:Type="String">Belum ada data harian per staff pada periode ini.</Data></Cell>
   </Row>
   @endforelse
  </Table>
 </Worksheet>
</Workbook>
