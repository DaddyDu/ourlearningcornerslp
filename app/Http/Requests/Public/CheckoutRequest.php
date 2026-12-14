<?php

namespace App\Http\Requests\Public;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Enrollment;
use App\Models\Order;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isGuest = $this->user() === null;

        return [
            'workshop_id' => ['required', 'integer', Rule::exists('workshops', 'id')->where('is_active', true)],
            'workshop_variant_id' => [
                'nullable',
                'integer',
                Rule::exists('workshop_variants', 'id')
                    ->where('workshop_id', $this->integer('workshop_id'))
                    ->where('is_active', true),
            ],
            'payment_method' => ['required', 'string', Rule::enum(PaymentMethod::class)],
            'name' => [Rule::requiredIf($isGuest), 'nullable', 'string', 'max:255'],
            'email' => [
                Rule::requiredIf($isGuest),
                'nullable',
                'string',
                'email',
                'max:255',
                Rule::when($isGuest, [Rule::unique('users', 'email')]),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'child_name' => ['nullable', 'string', 'max:255'],
            'child_age' => ['nullable', 'string', 'max:100'],
            'password' => [Rule::requiredIf($isGuest), 'nullable', 'string', 'confirmed', Password::defaults()],
            'terms_accepted' => ['accepted'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->user();

                if ($user === null || $validator->errors()->has('workshop_id')) {
                    return;
                }

                $alreadyEnrolled = Enrollment::query()
                    ->where('user_id', $user->id)
                    ->where('workshop_id', $this->integer('workshop_id'))
                    ->exists();

                if ($alreadyEnrolled) {
                    $validator->errors()->add('workshop_id', 'You are already enrolled in this workshop.');

                    return;
                }

                $existingOrder = Order::query()
                    ->where('user_id', $user->id)
                    ->where('workshop_id', $this->integer('workshop_id'))
                    ->whereIn('status', [OrderStatus::Pending, OrderStatus::Paid])
                    ->latest('id')
                    ->first();

                if ($existingOrder !== null) {
                    $message = $existingOrder->status === OrderStatus::Pending
                        ? "This workshop is already registered (Ref: {$existingOrder->reference_number}) and waiting for payment/confirmation."
                        : 'You have already registered and paid for this workshop.';

                    $validator->errors()->add('workshop_id', $message);
                }
            },
        ];
    }
}
