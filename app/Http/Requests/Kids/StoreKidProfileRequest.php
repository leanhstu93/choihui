<?php

declare(strict_types=1);

namespace App\Http\Requests\Kids;

use App\Models\Kids\KidProfile;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator as ValidatorFactory;
use Illuminate\Validation\Rule;

/**
 * Thêm hoặc sửa hồ sơ con (document/11-goc-cua-con.md K3, K13).
 */
class StoreKidProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return self::rulesFor();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function makeValidator(array $data): ValidatorContract
    {
        return ValidatorFactory::make($data, self::rulesFor(), [], [
            'nickname' => 'tên ở nhà',
            'grade' => 'lớp',
            'avatar' => 'hình đại diện',
            'play_minutes_per_day' => 'số phút chơi',
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public static function rulesFor(): array
    {
        return [
            'nickname' => ['required', 'string', 'max:30'],
            'grade' => ['required', 'integer', 'min:1', 'max:5'],
            'avatar' => ['required', Rule::in(array_keys(KidProfile::AVATARS))],
            'play_minutes_per_day' => ['required', 'integer', 'min:0', 'max:60'],
        ];
    }
}
