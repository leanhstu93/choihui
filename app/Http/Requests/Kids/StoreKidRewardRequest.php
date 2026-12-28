<?php

declare(strict_types=1);

namespace App\Http\Requests\Kids;

use App\Models\Kids\KidReward;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator as ValidatorFactory;
use Illuminate\Validation\Rule;

/**
 * Thêm hoặc sửa phần thưởng (document/11-goc-cua-con.md K12).
 */
class StoreKidRewardRequest extends FormRequest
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
        return ValidatorFactory::make($data, self::rulesFor(), [], ['title' => 'tên phần thưởng', 'icon' => 'biểu tượng', 'cost' => 'số sao']);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public static function rulesFor(): array
    {
        return [
            'title' => ['required', 'string', 'max:60'],
            'icon' => ['required', Rule::in(array_keys(KidReward::ICONS))],
            'cost' => ['required', 'integer', 'min:1', 'max:1000'],
        ];
    }
}
