<?php

namespace App\Http\Requests\Concerns;

use App\Models\Contact;
use App\Models\RealtorUser;
use Illuminate\Validation\Validator;

trait ValidatesEstateOrganization
{
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (backpack_user()?->organization_id === null) {
                return;
            }

            $relationships = [
                'agent' => RealtorUser::class, 'agent_id' => RealtorUser::class,
                'seller' => Contact::class, 'owner' => Contact::class, 'seller_id' => Contact::class,
                'buyer' => Contact::class, 'buyer_id' => Contact::class,
                'propertyAgent' => RealtorUser::class, 'property_agent_id' => RealtorUser::class,
                'infoSource' => RealtorUser::class, 'info_source_id' => RealtorUser::class,
                'renter_id' => Contact::class, 'temporary_agent_id' => RealtorUser::class,
            ];

            foreach ($relationships as $field => $model) {
                $value = $this->input($field);
                if ($value === null || $value === '') {
                    continue;
                }

                if ((!is_int($value) && !is_string($value)) || !ctype_digit((string) $value)
                    || !$model::query()->whereKey($value)->exists()) {
                    $validator->errors()->add($field, 'Ընտրված գրառումը ձեր կազմակերպությանը չի պատկանում։');
                }
            }
        });
    }
}
