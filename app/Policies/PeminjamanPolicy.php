<?php

namespace App\Policies;

use App\Models\Anggota;
use App\Models\Peminjaman;

class PeminjamanPolicy
{
    public function view(Anggota $user, Peminjaman $peminjaman): bool
    {
        return $peminjaman->anggota_id === $user->id || $user->isAdmin();
    }

    public function update(Anggota $user, Peminjaman $peminjaman): bool
    {
        return $user->isAdmin();
    }

    public function delete(Anggota $user, Peminjaman $peminjaman): bool
    {
        return $user->isAdmin();
    }
}
