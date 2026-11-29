<?php echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<?mso-application progid="Excel.Sheet"?>' . "\n"; ?>
@php
    $branchName = $branch?->name ?? 'Apotek Hutama';
    $branchAddress = $branch?->address ?? '';
    $periodeStr = $startDate === $endDate
        ? \Carbon\Carbon::parse($startDate)->format('d/m/Y')
        : \Carbon\Carbon::parse($startDate)->format('d/m/Y') . ' s/d ' . \Carbon\Carbon::parse($endDate)->format('d/m/Y');
    $filterLabel = $keyword !== '' ? $keyword : ($channel !== 'all' ? $channel : 'Semua Sumber');
    $xml = fn($val) => htmlspecialchars((string) ($val ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
@endphp
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:o="urn:schemas-microsoft-com:office:office"
 xmlns:x="urn:schemas-microsoft-com:office:excel"
 xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
 <Styles>
  <!-- Normal Style -->
  <Style ss:ID="Default" ss:Name="Normal">
   <Alignment ss:Vertical="Center"/>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Color="#0F172A"/>
  </Style>
  
  <!-- Header / Title Styles -->
  <Style ss:ID="Title">
   <Font ss:FontName="Calibri" ss:Size="14" ss:Bold="1" ss:Color="#0F172A"/>
  </Style>
  <Style ss:ID="Branch">
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#047857"/>
  </Style>
  <Style ss:ID="Subtitle">
   <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#475569"/>
  </Style>

  <!-- Summary KPI Card: Penjualan (Hijau Emerald) -->
  <Style ss:ID="CardSales">
   <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#059669"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#059669"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#A7F3D0"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#A7F3D0"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10.5" ss:Bold="1" ss:Color="#065F46"/>
   <Interior ss:Color="#ECFDF5" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="CardSalesRp">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#059669"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#A7F3D0"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#059669"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#A7F3D0"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#047857"/>
   <Interior ss:Color="#ECFDF5" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0"/>
  </Style>

  <!-- Summary KPI Card: Pengeluaran (Merah / Rose) -->
  <Style ss:ID="CardExpense">
   <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E11D48"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#E11D48"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#FECDD3"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#FECDD3"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10.5" ss:Bold="1" ss:Color="#9F1239"/>
   <Interior ss:Color="#FFF1F2" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="CardExpenseRp">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E11D48"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#FECDD3"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E11D48"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#FECDD3"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#BE123C"/>
   <Interior ss:Color="#FFF1F2" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0"/>
  </Style>

  <!-- Summary KPI Card: Pembelian Faktur PBF (Biru Indigo) -->
  <Style ss:ID="CardPurchase">
   <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#4F46E5"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#4F46E5"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#C7D2FE"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#C7D2FE"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10.5" ss:Bold="1" ss:Color="#3730A3"/>
   <Interior ss:Color="#EEF2FF" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="CardPurchaseRp">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#4F46E5"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#C7D2FE"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#4F46E5"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#C7D2FE"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#4338CA"/>
   <Interior ss:Color="#EEF2FF" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0"/>
  </Style>

  <!-- Summary KPI Card: Selisih Kas Bersih (Gelap / Slate) -->
  <Style ss:ID="CardNet">
   <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0F172A"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#0F172A"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="10.5" ss:Bold="1" ss:Color="#0F172A"/>
   <Interior ss:Color="#F1F5F9" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="CardNetRp">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0F172A"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0F172A"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
   </Borders>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#0F172A"/>
   <Interior ss:Color="#F1F5F9" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0"/>
  </Style>

  <!-- Section Header Banners -->
  <Style ss:ID="BannerDaily">
   <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#FFFFFF"/>
   <Interior ss:Color="#0F172A" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="BannerSales">
   <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#FFFFFF"/>
   <Interior ss:Color="#047857" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="BannerExpense">
   <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#FFFFFF"/>
   <Interior ss:Color="#BE123C" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="BannerPurchase">
   <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#FFFFFF"/>
   <Interior ss:Color="#4338CA" ss:Pattern="Solid"/>
  </Style>

  <!-- Table Headers (TH) -->
  <Style ss:ID="ThDark">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0F172A"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0F172A"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0F172A"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0F172A"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#FFFFFF"/>
   <Interior ss:Color="#1E293B" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="ThGreen">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#065F46"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#065F46"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#065F46"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#065F46"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#FFFFFF"/>
   <Interior ss:Color="#047857" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="ThRed">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#9F1239"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#9F1239"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#9F1239"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#9F1239"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#FFFFFF"/>
   <Interior ss:Color="#BE123C" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="ThBlue">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#3730A3"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#3730A3"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#3730A3"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#3730A3"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#FFFFFF"/>
   <Interior ss:Color="#4338CA" ss:Pattern="Solid"/>
  </Style>

  <!-- Cell Data Styles: Neutral -->
  <Style ss:ID="TdCenter">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#334155"/>
  </Style>
  <Style ss:ID="TdLeft">
   <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#334155"/>
  </Style>

  <!-- Cell Data: Penjualan (Soft Green tint) -->
  <Style ss:ID="TdSalesRp">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#047857"/>
   <Interior ss:Color="#F0FDF4" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0"/>
  </Style>

  <!-- Cell Data: Pengeluaran (Soft Rose tint) -->
  <Style ss:ID="TdExpenseRp">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#BE123C"/>
   <Interior ss:Color="#FFF1F2" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0"/>
  </Style>

  <!-- Cell Data: Shopee (Soft Amber tint) -->
  <Style ss:ID="TdShopeeRp">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#B45309"/>
   <Interior ss:Color="#FFFBEB" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0"/>
  </Style>

  <!-- Cell Data: Pembelian Faktur PBF (Soft Indigo tint) -->
  <Style ss:ID="TdPurchaseRp">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#4338CA"/>
   <Interior ss:Color="#EEF2FF" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0"/>
  </Style>

  <!-- Cell Data: Net Kas Bersih -->
  <Style ss:ID="TdNetRp">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="10" ss:Bold="1" ss:Color="#0F172A"/>
   <Interior ss:Color="#F8FAFC" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0"/>
  </Style>

  <!-- Total Summary Rows -->
  <Style ss:ID="TotalLabel">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Double" ss:Weight="2" ss:Color="#0F172A"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0F172A"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0F172A"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0F172A"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="10.5" ss:Bold="1" ss:Color="#0F172A"/>
   <Interior ss:Color="#F1F5F9" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="TotalSalesRp">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Double" ss:Weight="2" ss:Color="#059669"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#059669"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#059669"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#059669"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#047857"/>
   <Interior ss:Color="#D1FAE5" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0"/>
  </Style>
  <Style ss:ID="TotalExpenseRp">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Double" ss:Weight="2" ss:Color="#E11D48"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E11D48"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E11D48"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E11D48"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#BE123C"/>
   <Interior ss:Color="#FFE4E6" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0"/>
  </Style>
  <Style ss:ID="TotalPurchaseRp">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Double" ss:Weight="2" ss:Color="#4F46E5"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#4F46E5"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#4F46E5"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#4F46E5"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#4338CA"/>
   <Interior ss:Color="#E0E7FF" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0"/>
  </Style>
  <Style ss:ID="TotalNetRp">
   <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
   <Borders><Border ss:Position="Bottom" ss:LineStyle="Double" ss:Weight="2" ss:Color="#0F172A"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0F172A"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0F172A"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0F172A"/></Borders>
   <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#0F172A"/>
   <Interior ss:Color="#E2E8F0" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="#,##0"/>
  </Style>

  <!-- Tag Shopee Badge -->
  <Style ss:ID="BadgeShopee">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Font ss:FontName="Calibri" ss:Size="9.5" ss:Bold="1" ss:Color="#9A3412"/>
   <Interior ss:Color="#FFEDD5" ss:Pattern="Solid"/>
  </Style>
 </Styles>

 <!-- ================= SHEET 1: REKAP HARIAN & KAS ================= -->
 <Worksheet ss:Name="Rekap Arus Kas Harian">
  <Table ss:DefaultRowHeight="20">
   <Column ss:Width="85"/>   <!-- Tanggal -->
   <Column ss:Width="65"/>   <!-- Trx -->
   <Column ss:Width="125"/>  <!-- Penjualan (Hijau) -->
   <Column ss:Width="125"/>  <!-- Pengeluaran Total (Merah) -->
   <Column ss:Width="110"/>  <!-- Belanja Shopee (Kuning) -->
   <Column ss:Width="125"/>  <!-- Pembelian Faktur (Biru) -->
   <Column ss:Width="130"/>  <!-- Selisih Kas Bersih -->

   <!-- Header -->
   <Row ss:Height="24">
    <Cell ss:MergeAcross="6" ss:StyleID="Title"><Data ss:Type="String">LAPORAN REKAPITULASI PENJUALAN, PENGELUARAN &amp; PEMBELIAN</Data></Cell>
   </Row>
   <Row ss:Height="18">
    <Cell ss:MergeAcross="6" ss:StyleID="Branch"><Data ss:Type="String">{{ $xml($branchName) }} {{ $branchAddress ? '— ' . $xml($branchAddress) : '' }}</Data></Cell>
   </Row>
   <Row ss:Height="16">
    <Cell ss:MergeAcross="6" ss:StyleID="Subtitle"><Data ss:Type="String">Periode: {{ $xml($periodeStr) }} | Filter: {{ $xml($filterLabel) }} | Digenerate: {{ now()->format('d/m/Y H:i') }}</Data></Cell>
   </Row>
   <Row ss:Height="8"/>

   <!-- KPI Cards Section -->
   <Row ss:Height="22">
    <Cell ss:StyleID="CardSales"><Data ss:Type="String">TOTAL PENJUALAN ({{ $totalTransactions }} Trx)</Data></Cell>
    <Cell ss:StyleID="CardSalesRp"><Data ss:Type="Number">{{ $totalSales }}</Data></Cell>
    <Cell><Data ss:Type="String"></Data></Cell>
    <Cell ss:StyleID="CardExpense"><Data ss:Type="String">BIAYA OPERASIONAL</Data></Cell>
    <Cell ss:StyleID="CardExpenseRp"><Data ss:Type="Number">{{ $totalExpenses }}</Data></Cell>
    <Cell ss:StyleID="CardPurchase"><Data ss:Type="String">PEMBELIAN PRODUK (PBF &amp; SHOPEE)</Data></Cell>
    <Cell ss:StyleID="CardPurchaseRp"><Data ss:Type="Number">{{ $totalPurchases }}</Data></Cell>
   </Row>
   <Row ss:Height="22">
    <Cell ss:StyleID="CardSales"><Data ss:Type="String"> - Tunai: Rp {{ number_format($cashSales, 0, ',', '.') }} | QRIS: Rp {{ number_format($qrisSales, 0, ',', '.') }}</Data></Cell>
    <Cell ss:StyleID="CardSales"><Data ss:Type="String"></Data></Cell>
    <Cell><Data ss:Type="String"></Data></Cell>
    <Cell ss:StyleID="CardExpense"><Data ss:Type="String"> - Beli Shopee/Online: Rp {{ number_format($totalMarketplacePurchases ?? 0, 0, ',', '.') }}</Data></Cell>
    <Cell ss:StyleID="CardExpense"><Data ss:Type="String"></Data></Cell>
    <Cell ss:StyleID="CardNet"><Data ss:Type="String">ESTIMASI KAS BERSIH</Data></Cell>
    <Cell ss:StyleID="CardNetRp"><Data ss:Type="Number">{{ $netCashFlow }}</Data></Cell>
   </Row>
   <Row ss:Height="10"/>

   <!-- Tabel Rekap Per Hari -->
   <Row ss:Height="22">
    <Cell ss:MergeAcross="6" ss:StyleID="BannerDaily"><Data ss:Type="String">  REKAPITULASI ARUS TRANSAKSI PER HARI</Data></Cell>
   </Row>
   <Row ss:Height="22">
    <Cell ss:StyleID="ThDark"><Data ss:Type="String">Tanggal</Data></Cell>
    <Cell ss:StyleID="ThDark"><Data ss:Type="String">Jml Trx</Data></Cell>
    <Cell ss:StyleID="ThGreen"><Data ss:Type="String">Penjualan (+)</Data></Cell>
    <Cell ss:StyleID="ThRed"><Data ss:Type="String">Biaya Operasional (-)</Data></Cell>
    <Cell ss:StyleID="ThRed"><Data ss:Type="String">Beli Shopee / Online</Data></Cell>
    <Cell ss:StyleID="ThBlue"><Data ss:Type="String">Beli Faktur PBF</Data></Cell>
    <Cell ss:StyleID="ThDark"><Data ss:Type="String">Selisih Kas Bersih</Data></Cell>
   </Row>

   @php
       $sumTrx = 0;
       $sumSales = 0;
       $sumExp = 0;
       $sumShopee = 0;
       $sumPurch = 0;
       $sumNet = 0;
   @endphp
   @forelse($dailyRows as $row)
   @php
       $sumTrx += $row['sales_count'];
       $sumSales += $row['sales_total'];
       $sumExp += $row['expense_total'];
       $sumShopee += $row['shopee_total'];
       $sumPurch += $row['purchase_total'];
       $sumNet += $row['net_total'];
   @endphp
   <Row ss:Height="20">
    <Cell ss:StyleID="TdCenter"><Data ss:Type="String">{{ \Carbon\Carbon::parse($row['date'])->format('d/m/Y') }}</Data></Cell>
    <Cell ss:StyleID="TdCenter"><Data ss:Type="Number">{{ $row['sales_count'] }}</Data></Cell>
    <Cell ss:StyleID="TdSalesRp"><Data ss:Type="Number">{{ $row['sales_total'] }}</Data></Cell>
    <Cell ss:StyleID="TdExpenseRp"><Data ss:Type="Number">{{ $row['expense_total'] }}</Data></Cell>
    <Cell ss:StyleID="TdShopeeRp"><Data ss:Type="Number">{{ $row['shopee_total'] }}</Data></Cell>
    <Cell ss:StyleID="TdPurchaseRp"><Data ss:Type="Number">{{ $row['pbf_total'] ?? $row['purchase_total'] }}</Data></Cell>
    <Cell ss:StyleID="TdNetRp"><Data ss:Type="Number">{{ $row['net_total'] }}</Data></Cell>
   </Row>
   @empty
   <Row ss:Height="22">
    <Cell ss:MergeAcross="6" ss:StyleID="TdCenter"><Data ss:Type="String">Belum ada transaksi pada periode ini.</Data></Cell>
   </Row>
   @endforelse

   <!-- Total Row -->
   <Row ss:Height="24">
    <Cell ss:StyleID="TotalLabel"><Data ss:Type="String">TOTAL</Data></Cell>
    <Cell ss:StyleID="TotalLabel"><Data ss:Type="Number">{{ $sumTrx }}</Data></Cell>
    <Cell ss:StyleID="TotalSalesRp"><Data ss:Type="Number">{{ $sumSales }}</Data></Cell>
    <Cell ss:StyleID="TotalExpenseRp"><Data ss:Type="Number">{{ $sumExp }}</Data></Cell>
    <Cell ss:StyleID="TotalExpenseRp"><Data ss:Type="Number">{{ $sumShopee }}</Data></Cell>
    <Cell ss:StyleID="TotalPurchaseRp"><Data ss:Type="Number">{{ $sumPurch }}</Data></Cell>
    <Cell ss:StyleID="TotalNetRp"><Data ss:Type="Number">{{ $sumNet }}</Data></Cell>
   </Row>
  </Table>
 </Worksheet>

 <!-- ================= SHEET 2: DETAIL PENJUALAN (HIJAU) ================= -->
 <Worksheet ss:Name="Rincian Penjualan">
  <Table ss:DefaultRowHeight="20">
   <Column ss:Width="110"/>  <!-- Tgl & Jam -->
   <Column ss:Width="130"/>  <!-- No Faktur -->
   <Column ss:Width="150"/>  <!-- Pelanggan -->
   <Column ss:Width="120"/>  <!-- Kasir -->
   <Column ss:Width="80"/>   <!-- Metode -->
   <Column ss:Width="130"/>  <!-- Total Penjualan -->

   <Row ss:Height="22">
    <Cell ss:MergeAcross="5" ss:StyleID="BannerSales"><Data ss:Type="String">  RINCIAN TRANSAKSI PENJUALAN APOTEK (UANG MASUK)</Data></Cell>
   </Row>
   <Row ss:Height="22">
    <Cell ss:StyleID="ThGreen"><Data ss:Type="String">Tanggal &amp; Waktu</Data></Cell>
    <Cell ss:StyleID="ThGreen"><Data ss:Type="String">Nomor Faktur</Data></Cell>
    <Cell ss:StyleID="ThGreen"><Data ss:Type="String">Pelanggan</Data></Cell>
    <Cell ss:StyleID="ThGreen"><Data ss:Type="String">Kasir</Data></Cell>
    <Cell ss:StyleID="ThGreen"><Data ss:Type="String">Metode</Data></Cell>
    <Cell ss:StyleID="ThGreen"><Data ss:Type="String">Total Tagihan (Rp)</Data></Cell>
   </Row>

   @php $sumSalesDetail = 0; @endphp
   @forelse($salesList as $sale)
   @php $sumSalesDetail += (float) $sale->grand_total; @endphp
   <Row ss:Height="20">
    <Cell ss:StyleID="TdCenter"><Data ss:Type="String">{{ \Carbon\Carbon::parse($sale->sale_date)->format('d/m/Y H:i') }}</Data></Cell>
    <Cell ss:StyleID="TdLeft"><Data ss:Type="String">{{ $xml($sale->invoice_number) }}</Data></Cell>
    <Cell ss:StyleID="TdLeft"><Data ss:Type="String">{{ $xml($sale->customer?->name ?? 'Pelanggan Umum') }}</Data></Cell>
    <Cell ss:StyleID="TdLeft"><Data ss:Type="String">{{ $xml($sale->cashier?->name ?? '-') }}</Data></Cell>
    <Cell ss:StyleID="TdCenter"><Data ss:Type="String">{{ strtoupper($sale->payment_method) }}</Data></Cell>
    <Cell ss:StyleID="TdSalesRp"><Data ss:Type="Number">{{ $sale->grand_total }}</Data></Cell>
   </Row>
   @empty
   <Row ss:Height="22">
    <Cell ss:MergeAcross="5" ss:StyleID="TdCenter"><Data ss:Type="String">Tidak ada data penjualan pada periode ini.</Data></Cell>
   </Row>
   @endforelse

   <Row ss:Height="24">
    <Cell ss:MergeAcross="4" ss:StyleID="TotalLabel"><Data ss:Type="String">TOTAL PENJUALAN</Data></Cell>
    <Cell ss:StyleID="TotalSalesRp"><Data ss:Type="Number">{{ $sumSalesDetail }}</Data></Cell>
   </Row>
  </Table>
 </Worksheet>

 <!-- ================= SHEET 3: DETAIL PENGELUARAN & SHOPEE (MERAH) ================= -->
 <Worksheet ss:Name="Pengeluaran &amp; Shopee">
  <Table ss:DefaultRowHeight="20">
   <Column ss:Width="85"/>   <!-- Tgl -->
   <Column ss:Width="110"/>  <!-- No Jurnal -->
   <Column ss:Width="150"/>  <!-- Akun Beban -->
   <Column ss:Width="80"/>   <!-- Channel -->
   <Column ss:Width="230"/>  <!-- Keterangan -->
   <Column ss:Width="130"/>  <!-- Nominal -->

   <Row ss:Height="22">
    <Cell ss:MergeAcross="5" ss:StyleID="BannerExpense"><Data ss:Type="String">  RINCIAN PENGELUARAN OPERASIONAL &amp; BELANJA ONLINE (UANG KELUAR)</Data></Cell>
   </Row>
   <Row ss:Height="22">
    <Cell ss:StyleID="ThRed"><Data ss:Type="String">Tanggal</Data></Cell>
    <Cell ss:StyleID="ThRed"><Data ss:Type="String">No Jurnal</Data></Cell>
    <Cell ss:StyleID="ThRed"><Data ss:Type="String">Akun Beban</Data></Cell>
    <Cell ss:StyleID="ThRed"><Data ss:Type="String">Sumber</Data></Cell>
    <Cell ss:StyleID="ThRed"><Data ss:Type="String">Keterangan / Keperluan</Data></Cell>
    <Cell ss:StyleID="ThRed"><Data ss:Type="String">Nominal Biaya (Rp)</Data></Cell>
   </Row>

   @php $sumExpenseDetail = 0; @endphp
   @forelse($expenseLines as $line)
   @php
       $desc = $line->memo ?: ($line->entry?->description ?? '-');
       $isShopee = str_contains(strtolower($desc . ' ' . ($line->entry?->description ?? '')), 'shopee');
       $sumExpenseDetail += (float) $line->debit;
   @endphp
   <Row ss:Height="20">
    <Cell ss:StyleID="TdCenter"><Data ss:Type="String">{{ $line->entry?->entry_date?->format('d/m/Y') }}</Data></Cell>
    <Cell ss:StyleID="TdLeft"><Data ss:Type="String">{{ $xml($line->entry?->entry_number) }}</Data></Cell>
    <Cell ss:StyleID="TdLeft"><Data ss:Type="String">{{ $xml($line->account?->code) }} - {{ $xml($line->account?->name) }}</Data></Cell>
    <Cell ss:StyleID="{{ $isShopee ? 'BadgeShopee' : 'TdCenter' }}"><Data ss:Type="String">{{ $isShopee ? 'SHOPEE' : 'OPERASIONAL' }}</Data></Cell>
    <Cell ss:StyleID="TdLeft"><Data ss:Type="String">{{ $xml($desc) }}</Data></Cell>
    <Cell ss:StyleID="{{ $isShopee ? 'TdShopeeRp' : 'TdExpenseRp' }}"><Data ss:Type="Number">{{ $line->debit }}</Data></Cell>
   </Row>
   @empty
   <Row ss:Height="22">
    <Cell ss:MergeAcross="5" ss:StyleID="TdCenter"><Data ss:Type="String">Tidak ada pengeluaran pada periode ini.</Data></Cell>
   </Row>
   @endforelse

   <Row ss:Height="24">
    <Cell ss:MergeAcross="4" ss:StyleID="TotalLabel"><Data ss:Type="String">TOTAL PENGELUARAN &amp; ONLINE</Data></Cell>
    <Cell ss:StyleID="TotalExpenseRp"><Data ss:Type="Number">{{ $sumExpenseDetail }}</Data></Cell>
   </Row>
  </Table>
 </Worksheet>

 <!-- ================= SHEET 4: PEMBELIAN FAKTUR PBF (BIRU) ================= -->
 <Worksheet ss:Name="Faktur Pembelian PBF">
  <Table ss:DefaultRowHeight="20">
   <Column ss:Width="85"/>   <!-- Tgl Faktur -->
   <Column ss:Width="120"/>  <!-- No Faktur Internal -->
   <Column ss:Width="120"/>  <!-- No Faktur PBF -->
   <Column ss:Width="180"/>  <!-- Supplier / PBF -->
   <Column ss:Width="85"/>   <!-- Jatuh Tempo -->
   <Column ss:Width="80"/>   <!-- Cara Bayar -->
   <Column ss:Width="120"/>  <!-- Total Faktur -->

   <Row ss:Height="22">
    <Cell ss:MergeAcross="6" ss:StyleID="BannerPurchase"><Data ss:Type="String">  DAFTAR FAKTUR &amp; PENERIMAAN BARANG DARI PBF</Data></Cell>
   </Row>
   <Row ss:Height="22">
    <Cell ss:StyleID="ThBlue"><Data ss:Type="String">Tgl Faktur</Data></Cell>
    <Cell ss:StyleID="ThBlue"><Data ss:Type="String">No. Faktur</Data></Cell>
    <Cell ss:StyleID="ThBlue"><Data ss:Type="String">No. Faktur PBF</Data></Cell>
    <Cell ss:StyleID="ThBlue"><Data ss:Type="String">Supplier (PBF)</Data></Cell>
    <Cell ss:StyleID="ThBlue"><Data ss:Type="String">Jatuh Tempo</Data></Cell>
    <Cell ss:StyleID="ThBlue"><Data ss:Type="String">Cara Bayar</Data></Cell>
    <Cell ss:StyleID="ThBlue"><Data ss:Type="String">Total Nilai (Rp)</Data></Cell>
   </Row>

   @php $sumPurchaseDetail = 0; @endphp
   @forelse($purchaseList as $inv)
   @php $sumPurchaseDetail += (float) $inv->grand_total; @endphp
   <Row ss:Height="20">
    <Cell ss:StyleID="TdCenter"><Data ss:Type="String">{{ $inv->invoice_date?->format('d/m/Y') }}</Data></Cell>
    <Cell ss:StyleID="TdLeft"><Data ss:Type="String">{{ $xml($inv->invoice_number) }}</Data></Cell>
    <Cell ss:StyleID="TdLeft"><Data ss:Type="String">{{ $xml($inv->supplier_invoice_number ?: '-') }}</Data></Cell>
    <Cell ss:StyleID="TdLeft"><Data ss:Type="String">{{ $xml($inv->supplier?->name ?? '-') }}</Data></Cell>
    <Cell ss:StyleID="TdCenter"><Data ss:Type="String">{{ $inv->due_date?->format('d/m/Y') ?? '-' }}</Data></Cell>
    <Cell ss:StyleID="TdCenter"><Data ss:Type="String">{{ strtoupper($inv->payment_type) }}</Data></Cell>
    <Cell ss:StyleID="TdPurchaseRp"><Data ss:Type="Number">{{ $inv->grand_total }}</Data></Cell>
   </Row>
   @empty
   <Row ss:Height="22">
    <Cell ss:MergeAcross="6" ss:StyleID="TdCenter"><Data ss:Type="String">Tidak ada faktur pembelian pada periode ini.</Data></Cell>
   </Row>
   @endforelse

   <Row ss:Height="24">
    <Cell ss:MergeAcross="5" ss:StyleID="TotalLabel"><Data ss:Type="String">TOTAL PEMBELIAN FAKTUR PBF</Data></Cell>
    <Cell ss:StyleID="TotalPurchaseRp"><Data ss:Type="Number">{{ $sumPurchaseDetail }}</Data></Cell>
   </Row>
  </Table>
 </Worksheet>
</Workbook>
