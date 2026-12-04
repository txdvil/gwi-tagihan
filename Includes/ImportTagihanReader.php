<?php

namespace GwiTagihan\Includes;

use Aspera\Spreadsheet\XLSX\Reader;
use Aspera\Spreadsheet\XLSX\ReaderConfiguration;

class ImportTagihanReader
{
    private array $rows;
    private array $headers;
    private array $headersIdentifier;

    public array $data = [];
    public array $monthReplacement = [
        'jan' => 'january',
        'feb' => 'february',
        'mar' => 'march',
        'apr' => 'april',
        'mei' => 'may',
        'juni' => 'june',
        'jun' => 'june',
        'juli' => 'july',
        'jul' => 'july',
        'agt' => 'august',
        'aug' => 'august',
        'sept' => 'september',
        'sep' => 'september',
        'okt' => 'october',
        'nov' => 'november',
        'des' => 'december',
    ];
    public array $monthReplacementFlip = [
        'january' => 'jan',
        'february' => 'feb',
        'march' => 'mar',
        'april' => 'apr',
        'may' => 'mei',
        'june' => 'juni',
        'july' => 'juli',
        'august' => 'agt',
        'september' => 'sep',
        'october' => 'okt',
        'november' => 'nov',
        'december' => 'des',
    ];

    public function __construct(string $filePath)
    {
        $reader = new Reader();
        $reader->open($filePath);

        foreach ($reader as $row) {
            $this->rows[] = $row;
        }

        $this->headersIdentifier = $this->discoverHeaders();
    }

    public function discoverHeaders(array $rows = []): array
    {
        $rows = $rows ?: $this->rows;
        $rows = array_shift($rows);
        $this->headers = $rows;

        // declare fixed columns as their position never changed
        $headers = [
            0 => 'no',
            1 => 'tahun_ajaran',
            2 => 'va',
            3 => 'nama',
            4 => 'jenjang',
            5 => 'kelas',
            6 => 'start_date',
            7 => 'end_date',
            8 => 'tunggakan',
            9 => 'ket_tunggakan',
            10 => 'up',
            11 => 'uk',
            12 => 'ut',
        ];

        // declare another fixed column but in a key name after we discovered dynamic columns
        $headersAfterDynamicKey = [
            'ket_bulan_piutang',
            'update_inv_spp',
            'kewajiban_period_total',
            'pembayaran_period_1_date',
            'pembayaran_period_1',
            'pembayaran_period_2_date',
            'pembayaran_period_2',
            'pembayaran_period_3_date',
            'pembayaran_period_3',
            'pembayaran_period_4_date',
            'pembayaran_period_4',
            'pembayaran_period_5_date',
            'pembayaran_period_5',
            'pembayaran_period_6_date',
            'pembayaran_period_6',
            'pembayaran_period_7_date',
            'pembayaran_period_7',
            'pembayaran_period_8_date',
            'pembayaran_period_8',
            'pembayaran_period_9_date',
            'pembayaran_period_9',
            'pembayaran_period_10_date',
            'pembayaran_period_10',
            'pembayaran_period_11_date',
            'pembayaran_period_11',
            'pembayaran_period_12_date',
            'pembayaran_period_12',
            'pembayaran_period_13_date',
            'pembayaran_period_13',
            'pembayaran_period_14_date',
            'pembayaran_period_14',
            'pembayaran_period_15_date',
            'pembayaran_period_15',
            'pembayaran_period_total',

            'sisa_kewajiban_total',
            'email_ortu',
            'kontak_ortu',
        ];

        // discover month column in headers start from 13th
        // by collect each of column until found column with value "bulan piutang"
        $lastColumn = 0;
        $kewajibanSetahunI = 0;
        for ($i = 13; $i < count($rows); $i++) {
            if (strtolower($rows[$i]) == 'bulan piutang') {
                $headers[$i] = 'bulan_piutang';
                $lastColumn = ++$i;
                break;
            }

            $headers[$i] = 'kewajiban_period_' . ++$kewajibanSetahunI;
        }

        // discover $headersAfterDynamicKey from $lastColumn and append each of column to $headers
        foreach ($headersAfterDynamicKey as $key) {
            $headers[$lastColumn] = $key;
            $lastColumn++;
        }

        return $headers;
    }

    public function prepare(array $rows = [], array $headers = [], array $headersIdentifier = [])
    {
        $headers = $headers ?: $this->headers;
        $headersIdentifier = $headersIdentifier ?: $this->headersIdentifier;

        $dateFormats = [
            // 23-November-23 or 7-November-23
            'j-F-y',
            // 23-11-23 or 7-5-23
            'j-n-y',
			// 23/11/23 or 7/5/23
            'j/n/y',
            // 7 7 23 or 7 7 23
            'j n y',
            // 23/11/2023 or 07/11/2023
            'd/m/Y',
            // 23/5/2023 or 7/5/2023
            'd/m/y',
            // 22 11 23 or 07 11 23
            'd m y',
            // 22 11 2023 or 7 7 2023
            'd m Y',
            // 03 October 2024
            'd F Y',
            // 10/3/2024
            'm/d/Y',
            // 10/3/24
            'm/d/y',
            // 10-3-2024
            'm-d-Y',
            // 10-3-24
            'm-d-y',
            // 10 3 2024
            'm d Y',
            // 10 3 24
            'm d y',
        ];

        $rows = $rows ?: $this->rows;
        $rows = array_slice($rows, 1);
        $data = [];

        foreach ($rows as $row) {
            $row_data = [];

            foreach ($headersIdentifier as $key => $header) {
                $row[$key] = str_replace('Rp.', '', $row[$key]);

                if ((strpos($header, 'kewajiban_') === false && strpos($header, 'pembayaran_') === false) || strpos($header, '_total') !== false) {
                    // if startwith ket_
                    if (strpos($header, 'ket_') !== false) {
                        $row_data[$header] = $row[$key];
                        continue;
                    }

                    $row_data[$header] = trim(str_replace(',', '', $row[$key]));

                    continue;
                }

                $columnNameWithoutNumber = preg_replace('/_[0-9]+/', '', $header);
                $row[$key] = str_replace(',', '', $row[$key]);

                // process kewajiban period
                if (strpos($header, 'kewajiban_') !== false) {
                    $row_data['kewajiban_period'][] = [
                        $columnNameWithoutNumber . '_date' => strtoupper($headers[$key]),
                        $columnNameWithoutNumber . '_amount' => intval($row[$key]),
                    ];

                    continue;
                }

                if (strpos($header, 'pembayaran_') !== false) {
                    if (!$headersIdentifier[$key] || !$row[$key] || strpos($headersIdentifier[$key], '_date') !== false) {
                        continue;
                    }

                    // get current loop key
                    $rawDate = $row[$key - 1] ?? '';
                    $convertedDate = str_replace(array_keys($this->monthReplacement), array_values($this->monthReplacement), strtolower($rawDate));

                    foreach ($dateFormats as $dateFormat) {
                        $columnDate = \DateTime::createFromFormat($dateFormat, $convertedDate);

                        if ($columnDate) {
                            break;
                        }
                    }

                    // if date not found, skip this column
                    if (!$columnDate) {
                        continue;
                        echo 'Tidak dapat membaca tanggal dari format ' . $rawDate . ' yang diubah menjadi ' . $convertedDate . ' pada baris ' . implode(', ', $row) . PHP_EOL;
                        exit;
                    }

                    $day = $columnDate->format('d');
                    $month = $columnDate->format('F');
                    $month = strtr(strtolower($month), $this->monthReplacementFlip);
                    $year = $columnDate->format('Y');

                    // check if there's two leading zero in year: 0023
                    if (strlen($year) == 4 && $year[0] == '0' && $year[1] == '0') {
                        $year = substr($year, 2);
                        $yearDate = \DateTime::createFromFormat('y', $year);
                        $year = $yearDate->format('Y');
                    }

                    $columnDate = $day && $month && $year ? $day . '-' . $month . '-' . $year : '';
                    $columnDate = strtr(strtolower($columnDate), $this->monthReplacementFlip);
                    $columnDate = strtoupper($columnDate);

                    $row_data['pembayaran_period'][] = [
                        $columnNameWithoutNumber . '_date' => $columnDate,
                        $columnNameWithoutNumber . '_amount' => intval($row[$key]),
                    ];
                }
            }

            // printf('<pre>%s - %s - %s</pre>', $row[$key - 1], $rawDate, print_r($columnDate, true));
            // printf('<pre>%s</pre>', print_r($row_data, true));

            $data[] = $row_data;
        }

        $this->data = $data;

        return $this;
    }

    public function getData(): array
    {
        return $this->data;
    }
}
