<?php

namespace GwiTagihan\Includes;

use Aspera\Spreadsheet\XLSX\Reader;

/**
 * Get data from broadcast tagihan file
 * Header Structure: phone_number, full_name, customer_name, company, nama, kelas, va, bulan, rp, ig, fb, tw, yt, web
 * Ignore Header: full_name, customer_name, company
 */
class BroadcastTagihanReader
{
    private Reader $reader;

    public string $type;

    protected array $rows;

    protected array $headers;

    protected array $headerIdentifiers;

    protected array $whatsappHeaderIdentifiers = [
        0 => 'phone_number',
        1 => 'full_name',
        2 => 'customer_name',
        3 => 'company',
        4 => 'nama',
        5 => 'kelas',
        6 => 'va',
        7 => 'bulan',
        8 => 'rp',
        9 => 'ig',
        10 => 'fb',
        11 => 'tw',
        12 => 'tk',
        13 => 'yt',
        14 => 'web',
    ];

    // NO	THN AJAR	NO VA	NAMA	KELAS	TUNGGAKAN	KET TUNGGAKAN	UP	UK	UT	DPP Juli	Tarif DPP per bln	DPP bln terutang	Ket Bulan DPP	Jumlah DPP terutang	Jumlah Kewajiban	Jumlah Pembayaran	Sisa yg harus dibayar	Inv sd BULAN	TGK INV	EMAIL ORTU
    protected array $emailHeaderIdentifiers = [
        0 => 'no',
        1 => 'thn_ajar',
        2 => 'va',
        3 => 'nama',
        4 => 'kelas',
        5 => 'tunggakan',
        6 => 'ket_tunggakan',
        7 => 'up',
        8 => 'uk',
        9 => 'ut',
        10 => 'dpp',
        11 => 'tarif_dpp_per_bln',
        12 => 'dpp_bln_terutang',
        13 => 'ket_bulan_dpp',
        14 => 'jumlah_dpp_terutang',
        15 => 'jumlah_kewajiban',
        16 => 'jumlah_pembayaran',
        17 => 'sisa_yg_harus_dibayar',
        18 => 'inv_sd_bulan',
        19 => 'tgk_inv',
        20 => 'phone_number',
        21 => 'email_ortu',
        22 => 'merge_filters',
        23 => 'merge_id',
    ];

    public array $data = [];

    /** Jumlah baris data per sheet, mis. ['FAM_1' => 60]. */
    public array $sheetCounts = [];

    /** Semua sheet dibaca; sheet tanpa header atau kosong dilewati. */
    public function __construct(string $filePath)
    {
        $reader = new Reader();
        $this->reader = $reader;
        $reader->open($filePath);

        $type = null;

        foreach ($reader->getSheets() as $index => $sheet) {
            if (!$reader->changeSheet($index)) {
                continue;
            }

            $this->rows = $this->getRows();
            if (!$this->rows) {
                continue;
            }

            $this->headers = $this->getHeaders();
            if (!$this->headers) {
                continue;
            }

            // jenis file ditentukan dari sheet pertama yang berisi header
            if ($type === null) {
                $type = count($this->headers) <= count($this->whatsappHeaderIdentifiers) ? 'whatsapp' : 'email';
                $this->type = $type;
                $this->headerIdentifiers = $type === 'whatsapp' ? $this->whatsappHeaderIdentifiers : $this->emailHeaderIdentifiers;
            }

            $sheetName = method_exists($sheet, 'getName') ? (string) $sheet->getName() : 'Sheet ' . ($index + 1);
            $rows = $this->getData($sheetName);
            if ($rows) {
                $this->sheetCounts[$sheetName] = count($rows);
                $this->data = array_merge($this->data, $rows);
            }
        }

        if ($type === null) {
            $this->type = 'whatsapp';
        }

        $reader->close();
    }

    public function getRows(): array
    {
        $rows = [];

        foreach ($this->reader as $row) {
            $rows[] = $row;
        }

        return $rows;
    }

    public function getHeaders(): array
    {
        return array_filter($this->rows[0] ?? [], function ($v) {
            return trim((string) $v) !== '';
        });
    }

    public function getData(string $sheetName = ''): array
    {
        $data = [];

        foreach ($this->rows as $index => $row) {
            if ($index === 0 || empty($row)) {
                continue;
            }

            $mappedRow = $this->mapRow($row);

            // baris tanpa VA (mis. hanya berisi link sosial media) dilewati
            if (empty($mappedRow['va'])) {
                continue;
            }
            if ($this->type === 'whatsapp' && empty($mappedRow['phone_number'])) {
                continue;
            }

            $mappedRow['_sheet'] = $sheetName;
            $mappedRow['_row'] = $index + 1;
            $data[] = $mappedRow;
        }

        return $data;
    }

    public function mapRow(array $row): array
    {
        $mappedRow = [];

        foreach ($row as $index => $value) {
            if (isset($this->headerIdentifiers[$index])) {
                $value = is_string($value) ? trim($value) : $value;
                // ekspor Qontak mengisi kolom kosong dengan teks "null"
                if (is_string($value) && strtolower($value) === 'null') {
                    $value = '';
                }
                $mappedRow[$this->headerIdentifiers[$index]] = $value;
            }
        }

        return $mappedRow;
    }
}
