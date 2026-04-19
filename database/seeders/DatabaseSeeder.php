<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Kategori;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::create([
            'nama'=>'Administrator',
            'email'=>'admin@gmail.com',
            'role'=>'1',
            'status'=>1,
            'hp'=>'081297979757',
            'password'=>bcrypt('admin123'),
        ]);
        User::create([
            'nama'=>'TegarSaputra',
            'email'=>'tegarsaputra@gmail.com',
            'role'=>'0',
            'status'=>1,
            'hp'=>'081282476827',
            'password'=>bcrypt('Tegar123'),
        ]);

        #data kategori
        Kategori::create([
        'nama_kategori' => 'Brownies' ,
        ]);
        Kategori::create([
        'nama_kategori' => 'Combro' ,
        ]);
        Kategori::create([
        'nama_kategori' => 'Dawet' ,
        ]);
        Kategori::create([
        'nama_kategori' => 'Mochi' ,
        ]);
        Kategori::create([
        'nama_kategori' => 'Wingko' ,
        ]);
    }
}
