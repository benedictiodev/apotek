<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\MasterSupplier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:import-d-b-supplier')]
#[Description('Command description')]
class ImportDBSupplier extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $filePath = storage_path('app/import/dsuplier.csv');

        if (! file_exists($filePath)) {
            $this->error("File tidak ditemukan: {$filePath}");

            return self::FAILURE;
        }

        $companies = Company::get();

        if ($companies->isEmpty()) {
            $this->error('Company tidak ditemukan.');
            return self::FAILURE;
        }

        $companyOptions = $companies->mapWithKeys(function ($company) {
            return [
                $company->id => $company->name,
            ];
        })->toArray();

        $companySelected = $this->choice(
            'Pilih Company',
            $companyOptions
        );

        $companyId = Company::where('name', $companySelected)->value('id');
        $this->info("Company Name yang dipilih: {$companySelected}");
        $this->info("Company ID yang dipilih: {$companyId}");

        $handle = fopen($filePath, 'r');

        if ($handle === false) {
            $this->error('File tidak dapat dibuka.');

            return self::FAILURE;
        }

        // Row pertama sebagai header
        $header = fgetcsv($handle, 0, ',', '"', '');

        if ($header === false) {
            fclose($handle);

            $this->error('File CSV kosong.');

            return self::FAILURE;
        }

        $rowNumber = 1;

        while (($data = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            $rowNumber++;

            $row = array_combine($header, $data);

            if ($row === false) {
                $this->warn("Format row {$rowNumber} tidak sesuai dengan header.");

                continue;
            }

            // Contoh
            $this->info("Processing row {$rowNumber}");

            $storeSupplier = MasterSupplier::create([
                'code' => $row['kode'],
                'name' => $row['nama'],
                'address' => $row['alamat'],
                'phone_number' => $row['no_Hp'],
                'email' => $row['email'],
                'bank_account_number' => $row['rekening'],
                'remarks' => $row['keterangan'] ?? '',
                'company_id' => $companyId,
            ]);
        }

        fclose($handle);

        $this->info("Selesai membaca CSV.");

        return self::SUCCESS;
    }
}
