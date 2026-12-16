<?php
declare(strict_types=1);

/**
 * Sumber data hierarki wilayah dalam negeri untuk Profil / Pop-up V2 (nama = kunci penyimpanan).
 */
function gig_profile_v2_domestic_wilayah_tree(): array
{
    return [
        'DKI Jakarta' => [
            'Kota Adm. Jakarta Pusat' => [
                'Menteng' => ['Pegangsaan', 'Menteng', 'Cikini'],
                'Tanah Abang' => ['Bendungan Hilir', 'Karet Tengsin', 'Gelora'],
            ],
            'Kota Adm. Jakarta Selatan' => [
                'Kebayoran Baru' => ['Senayan', 'Melawai', 'Selong'],
                'Setiabudi' => ['Karet', 'Kuningan Timur', 'Karet Semanggi'],
            ],
        ],
        'Jawa Barat' => [
            'Kota Depok' => [
                'Beji' => ['Pondok Cina', 'Beji', 'Kemiri Muka'],
            ],
            'Kota Bandung' => [
                'Coblong' => ['Lebak Siliwangi', 'Dago', 'Sadang Serang'],
            ],
        ],
        'Jawa Timur' => [
            'Kota Surabaya' => [
                'Gubeng' => ['Airlangga', 'Gubeng', 'Kertajaya'],
            ],
        ],
    ];
}