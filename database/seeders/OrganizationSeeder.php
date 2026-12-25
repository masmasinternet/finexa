<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Division;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Struktur grup Finexa: 1 induk (Management Satu Atap) + 5 perusahaan turunan (Rasi Bintang, Fiberone, Sigmatel, Fiber Store, Antares).
 * Password awal semua user: DEFAULT_PASSWORD di .env (bawaan: Password123!)
 */
class OrganizationSeeder extends Seeder
{
    protected array $companies = [
        ['code' => 'MSA', 'name' => 'Management Satu Atap', 'short_name' => 'MSA', 'is_holding' => true, 'theme' => 'msa', 'address' => 'Jl. H Samanhudi No 17, Karang Baru, Mojayan, Kec. Klaten Tengah, Kabupaten Klaten, Jawa Tengah 57416'],
        ['code' => 'PT1', 'name' => 'PT Rasi Bintang Perkasa', 'short_name' => 'Rasi Bintang', 'is_pkp' => true, 'doc_prefix' => 'RBP', 'theme' => 'rasibintang', 'address' => 'Jl. H Samanhudi No 17, Karang Baru, Mojayan, Kec. Klaten Tengah, Kabupaten Klaten, Jawa Tengah 57416', 'phone' => '(0272) 3392052', 'email' => 'info@rasibintang.net.id'],
        ['code' => 'PT2', 'name' => 'PT Jaringan Fiberone Indonesia', 'short_name' => 'Fiberone', 'is_pkp' => false, 'doc_prefix' => 'F1', 'theme' => 'fiberone'],
        ['code' => 'PT3', 'name' => 'PT Sinergi Mitra Telekomunikasi', 'short_name' => 'Sigmatel', 'is_pkp' => true, 'doc_prefix' => 'SIG', 'theme' => 'sigmatel'],
        ['code' => 'PT4', 'name' => 'PT Fiber Store Indonesia', 'short_name' => 'Fiber Store', 'is_pkp' => true, 'doc_prefix' => 'FS', 'theme' => 'fiberstore'],
        ['code' => 'PT5', 'name' => 'PT Antares Bintang Cemerlang', 'short_name' => 'Antares', 'is_pkp' => false, 'doc_prefix' => 'ANT', 'theme' => 'antares'],
    ];

    /** [kode, nama, tipe, kode induk] */
    protected array $holdingDivisions = [
        ['GRPFIN', 'Keuangan Grup', 'department', null],
        ['KONS', 'Konsolidasi & Pelaporan', 'division', 'GRPFIN'],
        ['TREAS', 'Treasury Grup', 'division', 'GRPFIN'],
        ['AUDIT', 'Audit Internal', 'department', null],
    ];

    protected array $divisions = [
        ['FINACC', 'Finance & Accounting', 'department', null],
        ['KASIR', 'Kasir & Treasury', 'division', 'FINACC'],
        ['AKUN', 'Akuntansi & Pajak', 'division', 'FINACC'],
        ['AR', 'Penagihan (Piutang)', 'division', 'FINACC'],
        ['OPS', 'Operasional & Teknik', 'department', null],
        ['SALES', 'Penjualan & Marketing', 'department', null],
        ['HRGA', 'SDM & Umum', 'department', null],
    ];

    /** Personel contoh perusahaan pertama (PT1). [username, nama, level, jabatan, divisi, atasan] */
    protected array $pt1People = [
        ['direktur', 'Direktur Utama', 'director', 'Direktur', null, null],
        ['agha', 'Agha Denisvar', 'manager', 'Manager Finance & Administration', 'FINACC', 'direktur'],
        ['nessa', 'Nessa Hadiyani', 'lead', 'Lead Accounting & Tax', 'AKUN', 'agha'],
        ['mashitoh', 'Mashitoh Diva Az Zahra', 'staff', 'Kasir', 'KASIR', 'nessa'],
        ['dina', 'Dina Lutfiatinisa', 'staff', 'Admin Penagihan', 'AR', 'nessa'],
    ];

    /** Personel contoh MSA. */
    protected array $msaPeople = [
        ['direktur.msa', 'Direktur Keuangan Grup', 'director', 'Direktur Keuangan Grup', null, null],
        ['manajer.msa', 'Manager Konsolidasi', 'manager', 'Manager Konsolidasi & Pelaporan', 'KONS', 'direktur.msa'],
        ['staf.msa', 'Staf Konsolidasi', 'staff', 'Analis Keuangan', 'KONS', 'manajer.msa'],
        ['auditor.msa', 'Auditor Internal', 'lead', 'Lead Audit Internal', 'AUDIT', 'direktur.msa'],
    ];

    public function run(): void
    {
        $password = env('DEFAULT_PASSWORD', 'Password123!');
        $domain = env('DEFAULT_EMAIL_DOMAIN', 'finexa.local');

        $byCode = [];
        foreach ($this->companies as $c) {
            $company = Company::firstOrCreate(['code' => $c['code']], $c + ['is_active' => true]);
            $byCode[$c['code']] = $company;
            foreach ($company->is_holding ? $this->holdingDivisions : $this->divisions as [$code, $name, $type, $parent]) {
                Division::firstOrCreate(
                    ['company_id' => $company->id, 'code' => $code],
                    ['name' => $name, 'type' => $type, 'parent_id' => $parent ? Division::where('company_id', $company->id)->where('code', $parent)->value('id') : null],
                );
            }
        }

        User::firstOrCreate(['username' => 'admin'], [
            'name' => 'Super Admin', 'email' => 'admin@'.$domain, 'password' => $password,
            'level' => 'super_admin', 'position' => 'Administrator Sistem', 'company_id' => $byCode['MSA']->id, 'is_active' => true,
        ]);

        $people = [['MSA', $this->msaPeople], ['PT1', $this->pt1People]];
        // Perusahaan lain: direktur, manager keuangan, lead akuntansi, kasir
        foreach (['PT2', 'PT3', 'PT4', 'PT5'] as $code) {
            $s = strtolower($code);
            $short = $byCode[$code]->shortName();
            $people[] = [$code, [
                ['direktur.'.$s, 'Direktur '.$short, 'director', 'Direktur', null, null],
                ['manajer.'.$s, 'Manager Keuangan '.$short, 'manager', 'Manager Finance', 'FINACC', 'direktur.'.$s],
                ['akuntan.'.$s, 'Lead Akuntansi '.$short, 'lead', 'Lead Accounting', 'AKUN', 'manajer.'.$s],
                ['kasir.'.$s, 'Kasir '.$short, 'staff', 'Kasir', 'KASIR', 'akuntan.'.$s],
            ]];
        }

        foreach ($people as [$code, $list]) {
            $company = $byCode[$code];
            foreach ($list as [$username, $name, $level, $position, $div, $sup]) {
                User::firstOrCreate(['username' => $username], [
                    'name' => $name, 'email' => $username.'@'.$domain, 'password' => $password,
                    'level' => $level, 'position' => $position, 'company_id' => $company->id,
                    'division_id' => $div ? Division::where('company_id', $company->id)->where('code', $div)->value('id') : null,
                    'supervisor_id' => $sup ? User::where('username', $sup)->value('id') : null,
                    'is_active' => true,
                ]);
            }
        }
    }
}
