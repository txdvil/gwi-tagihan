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

    public function __construct(string $filePath)
    {
        $reader = new Reader();
        $this->reader = $reader;

        $reader->open($filePath);

        $this->rows = $this->getRows();
        $this->headers = $this->getHeaders();

        // Decide which header identifiers to use
        $headerCount = count($this->headers);
        if ($headerCount <= count($this->whatsappHeaderIdentifiers)) {
            $this->type = 'whatsapp';
            $this->headerIdentifiers = $this->whatsappHeaderIdentifiers;
        } else {
            $this->type = 'email';
            $this->headerIdentifiers = $this->emailHeaderIdentifiers;
        }

        $this->data = $this->getData();

        $reader->close();
    }

    public function getRows(): array
    {
        $rows = [];

        foreach ($this->reader as $row) {
            $rows[] = $row;
        }

        return array_filter($rows, function ($row) {
            return !empty($row);
        });
    }

    public function getHeaders(): array
    {
        return array_filter($this->rows[0]);
    }

    public function getData(): array
    {
        $data = [];

        foreach ($this->rows as $index => $row) {
            if ($index === 0) {
                continue;
            }

            $mappedRow = $this->mapRow($row);
            if (!empty($mappedRow)) {
                $data[] = $mappedRow;
            }
        }

        // remove any row that doesn't have phone_number or va
        $data = array_filter($data, function ($row) {
            return !empty($row['va']);
        });

        if ($this->type === 'whatsapp') {
            $data = array_filter($data, function ($row) {
                return !empty($row['phone_number']);
            });
        }

        return $data;
    }

    public function mapRow(array $row): array
    {
        $mappedRow = [];

        foreach ($row as $index => $value) {
            if (isset($this->headerIdentifiers[$index])) {
                $mappedRow[$this->headerIdentifiers[$index]] = $value;
            }
        }

        return $mappedRow;
    }
}