<?php

declare(strict_types=1);

namespace App\Models\Kids;

use App\Models\Concerns\OwnedByUser;
use App\Policies\Kids\KidsPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * Lớp gốc của mọi model trong Góc của con: khóa ULID, thuộc về một tài khoản, chung một policy.
 *
 * @property string $id
 * @property int $user_id
 */
#[UsePolicy(KidsPolicy::class)]
abstract class KidModel extends Model
{
    use HasUlids, OwnedByUser;
}
