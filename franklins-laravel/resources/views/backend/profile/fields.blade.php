{{-- The details of an account that can be changed. $person --}}
<x-backend.field name="first_name" label="First name" :value="$person->user_first_name" maxlength="100" required />
<x-backend.field name="last_name" label="Last name" :value="$person->user_last_name" maxlength="100" required />
<x-backend.field name="phone" label="Phone" type="tel" :value="$person->user_phone" maxlength="20" optional />
<x-backend.field name="dob" label="Date of birth" type="date" :value="$person->user_dob?->format('Y-m-d')" min="1900-01-01" :max="now()->subYears(\App\Http\Requests\Frontend\Auth\RegisterRequest::MINIMUM_AGE)->format('Y-m-d')" :optional="$person->user_dob === null" hint="21 or older." />
