<?php

use App\Shared\Support\XlsxTemplatePatcher;
use App\Shared\Support\XlsxWorkbook;

function buildSampleRdmZipWithSharedStrings(array $options = []): string
{
    $tmp = tempnam(sys_get_temp_dir(), 'patch_tpl_').'.xlsx';
    $zip = new ZipArchive;
    $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);

    $zip->addFromString('[Content_Types].xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
    <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
    <Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
    <Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>
    <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>
XML);

    $zip->addFromString('_rels/.rels', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML);

    $zip->addFromString('xl/workbook.xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
    <sheets>
        <sheet name="SUM 1" sheetId="1" r:id="rId1"/>
        <sheet name="RDM_META" sheetId="2" state="hidden" r:id="rId2"/>
    </sheets>
</workbook>
XML);

    $zip->addFromString('xl/_rels/workbook.xml.rels', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
    <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>
    <Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>
    <Relationship Id="rId4" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML);

    $zip->addFromString('xl/styles.xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts>
    <fills count="1"><fill><patternFill patternType="none"/></fill></fills>
    <borders count="1"><border><left/><right/><top/><bottom/></border></borders>
    <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
    <cellXfs count="2">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"/>
    </cellXfs>
</styleSheet>
XML);

    $zip->addFromString('xl/sharedStrings.xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="9" uniqueCount="9">
    <si><t>Nama</t></si>
    <si><t>Materi</t></si>
    <si><t>KKTP</t></si>
    <si><t>No</t></si>
    <si><t>ID Siswa</t></si>
    <si><t>Nisn</t></si>
    <si><t>Nama</t></si>
    <si><t>Nilai</t></si>
    <si><t>ENC_SECRET_001</t></si>
</sst>
XML);

    // Perhatikan baris 4 dilewati (sparse row) dan kolom F pada baris 7 masih kosong / belum dibuat
    $zip->addFromString('xl/worksheets/sheet1.xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <sheetData>
        <row r="2"><c r="A2" t="s"><v>0</v></c><c r="B2"><v>1</v></c></row>
        <row r="3"><c r="A3" t="s"><v>1</v></c><c r="B3" s="1" t="inlineStr"><is><t>Materi Lama</t></is></c></row>
        <row r="5"><c r="A5" t="s"><v>2</v></c><c r="B5" s="1"><v>75</v></c></row>
        <row r="6">
            <c r="A6" t="s"><v>3</v></c>
            <c r="B6" t="s"><v>4</v></c>
            <c r="C6" t="s"><v>5</v></c>
            <c r="D6" t="s"><v>6</v></c>
            <c r="E6" t="s"><v>7</v></c>
        </row>
        <row r="7">
            <c r="A7"><v>1</v></c>
            <c r="B7" t="s"><v>8</v></c>
            <c r="C7" t="inlineStr"><is><t>0120000001</t></is></c>
            <c r="D7" t="inlineStr"><is><t>Ahmad Fulan</t></is></c>
            <c r="E7" s="1"/>
        </row>
    </sheetData>
    <sheetProtection sheet="1" objects="1" scenarios="1"/>
</worksheet>
XML);

    $zip->addFromString('xl/worksheets/sheet2.xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <sheetData>
        <row r="1"><c r="A1" t="inlineStr"><is><t>TOKEN_RAHASIA_RDM</t></is></c></row>
    </sheetData>
</worksheet>
XML);

    $zip->close();

    return $tmp;
}

it('mem-patch nilai, teks materi, dan KKTP pada template xlsx sambil menjaga ID Siswa, style, dan sheet tersembunyi tetap utuh', function () {
    $templatePath = buildSampleRdmZipWithSharedStrings();

    $inspected = XlsxTemplatePatcher::inspectSheets($templatePath);
    expect($inspected)->toHaveCount(2)
        ->and($inspected[0]['name'])->toBe('SUM 1')
        ->and($inspected[0]['rows'][6][4] ?? null)->toBe('Nilai')
        ->and($inspected[0]['rows'][7][1] ?? null)->toBe('ENC_SECRET_001');

    $patchedBinary = XlsxTemplatePatcher::patchFile($templatePath, [
        $inspected[0]['path'] => [
            ['row' => 3, 'col' => 1, 'value' => 'Thaharah & Wudhu'],
            ['row' => 5, 'col' => 1, 'value' => 80],
            ['row' => 7, 'col' => 4, 'value' => 93],
        ],
    ]);

    @unlink($templatePath);

    $outPath = tempnam(sys_get_temp_dir(), 'patched_out_').'.xlsx';
    file_put_contents($outPath, $patchedBinary);

    $sheetsAfter = XlsxWorkbook::readSheets($outPath, 'xlsx');
    expect($sheetsAfter)->toHaveCount(2)
        ->and($sheetsAfter[0]['rows'][1][1] ?? null)->toBe('Thaharah & Wudhu')
        ->and($sheetsAfter[0]['rows'][2][1] ?? null)->toBe('80')
        ->and($sheetsAfter[0]['rows'][4][1] ?? null)->toBe('ENC_SECRET_001')
        ->and($sheetsAfter[0]['rows'][4][4] ?? null)->toBe('93')
        ->and($sheetsAfter[1]['rows'][0][0] ?? null)->toBe('TOKEN_RAHASIA_RDM');

    // Pastikan atribut style (s="1") dan sheetProtection tetap terjaga di XML hasil patch
    $outZip = new ZipArchive;
    $outZip->open($outPath);
    $sheet1Xml = $outZip->getFromName('xl/worksheets/sheet1.xml');
    $outZip->close();
    @unlink($outPath);

    expect($sheet1Xml)->toContain('sheetProtection')
        ->and($sheet1Xml)->toContain('r="E7" s="1"');
});
