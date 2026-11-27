<?php echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<?mso-application progid="Excel.Sheet"?>' . "\n"; ?>
@php
    $periodeStr = \Carbon\Carbon::parse($startDate)->format('d/m/Y') . ' s/d ' . \Carbon\Carbon::parse($endDate)->format('d/m/Y');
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
  <Style ss:ID="ThLeft">
   <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="10.5" ss:Bold="1" ss:Color="#FFFFFF"/>
   <Interior ss:Color="#1E293B" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="ThCenter">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="10.5" ss:Bold="1" ss:Color="#FFFFFF"/>
   <Interior ss:Color="#1E293B" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="ThRight">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#1E293B"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="10.5" ss:Bold="1" ss:Color="#FFFFFF"/>
   <Interior ss:Color="#1E293B" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="TdLeft">
   <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/></Borders>
  </Style>
  <Style ss:ID="TdCenter">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/></Borders>
  </Style>
  <Style ss:ID="TdQty">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/></Borders>
   <NumberFormat ss:Format="#,##0"/>
  </Style>
  <Style ss:ID="TdRp">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/></Borders>
   <NumberFormat ss:Format="#,##0"/>
  </Style>
  <Style ss:ID="TotalLabel">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#0F172A"/>
   <Interior ss:Color="#F1F5F9" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="TotalRp">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#94A3B8"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#0F172A"/>
   <Interior ss:Color="#F1F5F9" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0"/>
  </Style>
 </Styles>

 <!-- SHEET 1: REKAP PER KASIR / SALES (KPI) -->
 <Worksheet ss:Name="Rekap Per Kasir KPI">
  <Table>
   <Column ss:Width="40"/>
   <Column ss:Width="175"/>
   <Column ss:Width="160"/>
   <Column ss:Width="90"/>
   <Column ss:Width="125"/>
   <Column ss:Width="125"/>
   <Column ss:Width="135"/>
   <Column ss:Width="140"/>
   <Column ss:Width="130"/>
   <Column ss:Width="90"/>

   <Row ss:Height="24">
    <Cell ss:MergeAcross="9" ss:StyleID="Title"><Data ss:Type="String">LAPORAN PENILAIAN KPI PENDAPATAN PER KASIR / SALES</Data></Cell>
   </Row>
   <Row ss:Height="20">
    <Cell ss:MergeAcross="9" ss:StyleID="Branch"><Data ss:Type="String">{!! $xml(strtoupper($selectedBranchName)) !!}</Data></Cell>
   </Row>
   <Row ss:Height="18">
    <Cell ss:MergeAcross="9" ss:StyleID="Subtitle"><Data ss:Type="String">Periode: {!! $xml($periodeStr) !!} | Dicetak: {{ now()->format('d/m/Y H:i') }} WIB</Data></Cell>
   </Row>
   <Row ss:Height="12"/>

   <Row ss:Height="22">
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">No</Data></Cell>
    <Cell ss:StyleID="ThLeft"><Data ss:Type="String">Nama Kasir / Sales</Data></Cell>
    <Cell ss:StyleID="ThLeft"><Data ss:Type="String">Cabang</Data></Cell>
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">Jml Trx</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">Tunai (Rp)</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">QRIS (Rp)</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">Transfer/Lain (Rp)</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">Total Pendapatan (Rp)</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">Unit Cost / ATV (Rp)</Data></Cell>
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">Kontribusi</Data></Cell>
   </Row>
   @forelse($cashierSummary as $idx => $cs)
   <Row ss:Height="19">
    <Cell ss:StyleID="TdCenter"><Data ss:Type="Number">{{ $idx + 1 }}</Data></Cell>
    <Cell ss:StyleID="TdLeft"><Data ss:Type="String">{!! $xml($cs['cashier_name']) !!}</Data></Cell>
    <Cell ss:StyleID="TdLeft"><Data ss:Type="String">{!! $xml($cs['branch_name']) !!}</Data></Cell>
    <Cell ss:StyleID="TdQty"><Data ss:Type="Number">{{ $cs['trx_count'] }}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ $cs['cash_total'] }}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ $cs['qris_total'] }}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ $cs['other_total'] }}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ $cs['total_omzet'] }}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ round($cs['avg_basket']) }}</Data></Cell>
    <Cell ss:StyleID="TdCenter"><Data ss:Type="String">{{ $cs['share_pct'] }}%</Data></Cell>
   </Row>
   @empty
   <Row ss:Height="22">
    <Cell ss:MergeAcross="9" ss:StyleID="TdCenter"><Data ss:Type="String">Belum ada data transaksi pada periode ini.</Data></Cell>
   </Row>
   @endforelse
   @if($cashierSummary->isNotEmpty())
   <Row ss:Height="22">
    <Cell ss:MergeAcross="2" ss:StyleID="TotalLabel"><Data ss:Type="String">TOTAL ALL KASIR / SALES</Data></Cell>
    <Cell ss:StyleID="TotalRp"><Data ss:Type="Number">{{ $cashierSummary->sum('trx_count') }}</Data></Cell>
    <Cell ss:StyleID="TotalRp"><Data ss:Type="Number">{{ $cashierSummary->sum('cash_total') }}</Data></Cell>
    <Cell ss:StyleID="TotalRp"><Data ss:Type="Number">{{ $cashierSummary->sum('qris_total') }}</Data></Cell>
    <Cell ss:StyleID="TotalRp"><Data ss:Type="Number">{{ $cashierSummary->sum('other_total') }}</Data></Cell>
    <Cell ss:StyleID="TotalRp"><Data ss:Type="Number">{{ $cashierSummary->sum('total_omzet') }}</Data></Cell>
    <Cell ss:StyleID="TotalRp"><Data ss:Type="Number">{{ round($overallUnitCost ?? 0) }}</Data></Cell>
    <Cell ss:StyleID="TotalLabel"><Data ss:Type="String">100%</Data></Cell>
   </Row>
   @endif
  </Table>
 </Worksheet>

 <!-- SHEET 2: REKAP PER CABANG -->
 <Worksheet ss:Name="Rekap Per Cabang">
  <Table>
   <Column ss:Width="40"/>
   <Column ss:Width="200"/>
   <Column ss:Width="100"/>
   <Column ss:Width="110"/>
   <Column ss:Width="150"/>
   <Column ss:Width="90"/>

   <Row ss:Height="24">
    <Cell ss:MergeAcross="5" ss:StyleID="Title"><Data ss:Type="String">REKAP PENDAPATAN PER CABANG</Data></Cell>
   </Row>
   <Row ss:Height="18">
    <Cell ss:MergeAcross="5" ss:StyleID="Subtitle"><Data ss:Type="String">Periode: {!! $xml($periodeStr) !!}</Data></Cell>
   </Row>
   <Row ss:Height="12"/>

   <Row ss:Height="22">
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">No</Data></Cell>
    <Cell ss:StyleID="ThLeft"><Data ss:Type="String">Nama Cabang</Data></Cell>
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">Kode</Data></Cell>
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">Jumlah Trx</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">Total Pendapatan (Rp)</Data></Cell>
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">Kontribusi</Data></Cell>
   </Row>
   @forelse($branchSummary as $idx => $bs)
   <Row ss:Height="19">
    <Cell ss:StyleID="TdCenter"><Data ss:Type="Number">{{ $idx + 1 }}</Data></Cell>
    <Cell ss:StyleID="TdLeft"><Data ss:Type="String">{!! $xml($bs['branch_name']) !!}</Data></Cell>
    <Cell ss:StyleID="TdCenter"><Data ss:Type="String">{!! $xml($bs['branch_code']) !!}</Data></Cell>
    <Cell ss:StyleID="TdQty"><Data ss:Type="Number">{{ $bs['trx_count'] }}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ $bs['total_omzet'] }}</Data></Cell>
    <Cell ss:StyleID="TdCenter"><Data ss:Type="String">{{ $bs['share_pct'] }}%</Data></Cell>
   </Row>
   @empty
   <Row ss:Height="22">
    <Cell ss:MergeAcross="5" ss:StyleID="TdCenter"><Data ss:Type="String">Belum ada transaksi cabang pada periode ini.</Data></Cell>
   </Row>
   @endforelse
   @if($branchSummary->isNotEmpty())
   <Row ss:Height="22">
    <Cell ss:MergeAcross="2" ss:StyleID="TotalLabel"><Data ss:Type="String">TOTAL ALL CABANG</Data></Cell>
    <Cell ss:StyleID="TotalRp"><Data ss:Type="Number">{{ $branchSummary->sum('trx_count') }}</Data></Cell>
    <Cell ss:StyleID="TotalRp"><Data ss:Type="Number">{{ $branchSummary->sum('total_omzet') }}</Data></Cell>
    <Cell ss:StyleID="TotalLabel"><Data ss:Type="String">100%</Data></Cell>
   </Row>
   @endif
  </Table>
 </Worksheet>

 <!-- SHEET 3: UNIT COST HARIAN PER SALES -->
 @if(isset($unitCostDailyRows))
 <Worksheet ss:Name="Unit Cost Harian">
  <Table>
   <Column ss:Width="40"/>
   <Column ss:Width="110"/>
   <Column ss:Width="180"/>
   <Column ss:Width="140"/>
   <Column ss:Width="110"/>
   <Column ss:Width="130"/>
   <Row ss:Height="24">
    <Cell ss:MergeAcross="5" ss:StyleID="Title"><Data ss:Type="String">RINCIAN KPI UNIT COST HARIAN PER SALES</Data></Cell>
   </Row>
   <Row ss:Height="18">
    <Cell ss:MergeAcross="5" ss:StyleID="Subtitle"><Data ss:Type="String">Periode: {!! $xml($periodeStr) !!}</Data></Cell>
   </Row>
   <Row ss:Height="12"/>
   <Row ss:Height="22">
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">No</Data></Cell>
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">Tanggal</Data></Cell>
    <Cell ss:StyleID="ThLeft"><Data ss:Type="String">Nama Sales</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">Total Pendapatan (Rp)</Data></Cell>
    <Cell ss:StyleID="ThCenter"><Data ss:Type="String">Jumlah Transaksi</Data></Cell>
    <Cell ss:StyleID="ThRight"><Data ss:Type="String">Unit Cost (Rp)</Data></Cell>
   </Row>
   @forelse($unitCostDailyRows as $idx => $uc)
   <Row ss:Height="19">
    <Cell ss:StyleID="TdCenter"><Data ss:Type="Number">{{ $idx + 1 }}</Data></Cell>
    <Cell ss:StyleID="TdCenter"><Data ss:Type="String">{{ $uc['date'] }}</Data></Cell>
    <Cell ss:StyleID="TdLeft"><Data ss:Type="String">{!! $xml($uc['sales_name']) !!}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ $uc['total_revenue'] }}</Data></Cell>
    <Cell ss:StyleID="TdQty"><Data ss:Type="Number">{{ $uc['trx_count'] }}</Data></Cell>
    <Cell ss:StyleID="TdRp"><Data ss:Type="Number">{{ round($uc['unit_cost']) }}</Data></Cell>
   </Row>
   @empty
   <Row ss:Height="22">
    <Cell ss:MergeAcross="5" ss:StyleID="TdCenter"><Data ss:Type="String">Belum ada data Unit Cost harian pada periode ini.</Data></Cell>
   </Row>
   @endforelse
  </Table>
 </Worksheet>
 @endif
</Workbook>
