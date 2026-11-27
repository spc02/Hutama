<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<?php echo '<?mso-application progid="Excel.Sheet"?>'; ?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
 <Styles>
  <Style ss:ID="Header"><Font ss:Bold="1"/><Interior ss:Color="#E2E8F0" ss:Pattern="Solid"/></Style>
  <Style ss:ID="Title"><Font ss:Bold="1" ss:Size="13"/></Style>
 </Styles>
 <Worksheet ss:Name="Laporan BPOM SIPNAP">
  <Table>
   <Row><Cell ss:StyleID="Title"><Data ss:Type="String">LAPORAN REGULASI BPOM / KEMENKES ({{ strtoupper($drugClass) }})</Data></Cell></Row>
   <Row><Cell><Data ss:Type="String">Periode: {{ $startDate }} s/d {{ $endDate }}</Data></Cell></Row>
   <Row></Row>
   <Row>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Kode Obat</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Nama Obat</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Golongan</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Satuan</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Stok Awal</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Pemasukan</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Pengeluaran</Data></Cell>
    <Cell ss:StyleID="Header"><Data ss:Type="String">Stok Akhir</Data></Cell>
   </Row>
   @foreach($rows as $r)
   <Row>
    <Cell><Data ss:Type="String">{{ $r['product']->code }}</Data></Cell>
    <Cell><Data ss:Type="String">{{ $r['product']->name }}</Data></Cell>
    <Cell><Data ss:Type="String">{{ strtoupper($r['product']->drug_class) }}</Data></Cell>
    <Cell><Data ss:Type="String">{{ $r['product']->baseUnit?->code ?? 'PCS' }}</Data></Cell>
    <Cell><Data ss:Type="Number">{{ $r['starting_stock'] }}</Data></Cell>
    <Cell><Data ss:Type="Number">{{ $r['inbound_qty'] }}</Data></Cell>
    <Cell><Data ss:Type="Number">{{ $r['outbound_qty'] }}</Data></Cell>
    <Cell><Data ss:Type="Number">{{ $r['ending_stock'] }}</Data></Cell>
   </Row>
   @endforeach
  </Table>
 </Worksheet>
</Workbook>
