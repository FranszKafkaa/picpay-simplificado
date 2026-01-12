<?php

namespace Database\Seeders;

use App\Enums\UserTypeEnum;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $usuario = User::create(
            [
                'name' => 'Marcelo Janke',
                'email' => 'marcelojanke@socorro.meu.deus',
                'password' => Hash::make('123'),
                'document' => '12345678965',
                'type' => UserTypeEnum::COMMON,
            ]
        );

        $logista = User::create(
            [
                'name' => 'Leroy Merlin',
                'email' => 'contato@leroymerlin.com',
                'password' => Hash::make('leroymerlin'),
                'document' => '12345678912345',
                'type' => UserTypeEnum::MERCHANT,
            ]
        );

        Wallet::insert([
            [
                'user_id' => $usuario->id,
                'balance' => 1000.0,
            ],
            [
                'user_id' => $logista->id,
                'balance' => 100000.0,
            ],
        ]);
    }
}
