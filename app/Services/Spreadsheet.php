<?php

namespace App\Services;

use ZipArchive;

/** Kleine Exporte als CSV (Excel-tauglich) und XLSX. */
class Spreadsheet
{
    public static function csv(array $rows): string
    {
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            // Zellen, die Excel als Formel lesen würde, entschärfen.
            fputcsv($out, array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v, $row), ';', '"', '');
        }
        rewind($out);

        return stream_get_contents($out);
    }

    public static function xlsx(array $rows): string
    {
        $sheet = '';
        foreach ($rows as $row) {
            $sheet .= '<row>';
            foreach ($row as $value) {
                $text = htmlspecialchars(preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $value), ENT_XML1 | ENT_QUOTES);
                $sheet .= '<c t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
            }
            $sheet .= '</row>';
        }
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $type = 'application/vnd.openxmlformats-officedocument.spreadsheetml';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $path = tempnam(sys_get_temp_dir(), 'vf');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $xml.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="'.$type.'.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="'.$type.'.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', $xml.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="'.$rel.'/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $xml.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="'.$rel.'/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', $xml.'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="'.$rel.'"><sheets><sheet name="Export" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml.'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$sheet.'</sheetData></worksheet>');
        $zip->close();
        $data = file_get_contents($path);
        unlink($path);

        return $data;
    }
}
