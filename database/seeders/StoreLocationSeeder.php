<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\StoreLocation;

class StoreLocationSeeder extends Seeder
{
    public function run(): void
    {
        $stores = [
            [
                'storeName' => 'Sport Indirect - IOI CITY MALL',
                'address' => 'LG-27A, LG Flr, IOI City Mall, Lbh IRC, Ioi Resort, 62502 Sepang, Selangor',
                'operationHour' => 'Monday - Sunday , 10:00am - 10:00pm',
                'phoneNo' => '03-5614 9757',
                'latitude' => 2.9703,
                'longitude' => 101.7127
            ],
            [
                'storeName' => 'Sport Indirect - Pavilion Bukit Jalil',
                'address' => '8, 4.88&4.93 Lvl 4 Pavilion Bkt Jalil, Jalan Bukit Jalil, Bandar Bkt Jalil, 57000 Kuala Lumpur, Federal Territory of Kuala Lumpur',
                'operationHour' => 'Monday - Sunday , 10:00am - 10:00pm',
                'phoneNo' => '03-5614 9757',
                'latitude' => 3.0518,
                'longitude' => 101.6721
            ],
            [
                'storeName' => 'Sport Indirect - Sunway Velocity',
                'address' => '4-15, 4ft Flr, SUNWAY VELOCITY, Jln Cheras, Maluri, 55100 Kuala Lumpur, Wilayah Persekutuan Kuala Lumpur',
                'operationHour' => 'Monday - Sunday , 10:00am - 10:00pm',
                'phoneNo' => '03-5614 9749',
                'latitude' => 3.1279,
                'longitude' => 101.7239
            ],
            [
                'storeName' => 'Sport Indirect - Mid Valley Megamall',
                'address' => 'Lot S-063 2nd Floor, Mid Valley Megamall, Lingkaran Syed Putra, Mid Valley City, 59200 Kuala Lumpur, Wilayah Persekutuan Kuala Lumpur',
                'operationHour' => 'Monday - Sunday , 10:00am - 10:00pm',
                'phoneNo' => '03-5614 9765',
                'latitude' => 3.1179,
                'longitude' => 101.6779
            ],
            [
                'storeName' => 'Sport Indirect - Petaling Jaya',
                'address' => '11, Jalan 219, Section 51A, Petaling Jaya, 46100 Selangor',
                'operationHour' => 'Monday - Sunday , 10:00am - 7:00pm',
                'phoneNo' => '03-5614 9778',
                'latitude' => 3.1147,
                'longitude' => 101.6359
            ],
        ];

        foreach ($stores as $data) {
            StoreLocation::updateOrCreate(
                ['storeName' => $data['storeName']],
                [
                    'address' => $data['address'],
                    'operationHour' => $data['operationHour'],
                    'phoneNo' => $data['phoneNo'],
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude']
                ]
            );
        }
    }
}