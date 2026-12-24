@extends('layouts.account')

@section('title', 'Settings')
@section('account_tab', 'settings')

@php($inputClass = 'w-full px-4 py-2.5 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-teal-600 focus:border-teal-600 transition')

@section('account_content')
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 md:p-8">
        <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="space-y-6" x-data="{ preview: @js($user->avatarUrl()) }">
            @csrf

            <div class="flex items-center gap-4">
                <template x-if="preview"><img :src="preview" alt="" class="w-20 h-20 rounded-full object-cover" /></template>
                <template x-if="!preview">
                    <div class="w-20 h-20 rounded-full bg-teal-100 text-teal-700 flex items-center justify-center text-3xl font-bold">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</div>
                </template>
                <label class="cursor-pointer inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-200 text-sm font-bold text-gray-700 hover:border-teal-500 hover:text-teal-700">
                    <x-shop.icon name="Upload" :size="16" /> Change photo
                    <input type="file" name="avatar" accept="image/*" class="sr-only" @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : preview" />
                </label>
                @error('avatar') <p class="text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="settings-name" class="block text-xs font-bold text-gray-800 mb-1.5"><span class="text-red-500">*</span> Name</label>
                    <input id="settings-name" type="text" name="name" value="{{ old('name', $user->name) }}" class="{{ $inputClass }}" required />
                    @error('name') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-800 mb-1.5">{{ $user->email ? 'Email' : 'Signed in with' }}</label>
                    <input type="text" value="{{ $user->email ?: ($user->login_phone ? \App\Support\Sms::display($user->login_phone) . ' (mobile)' : '') }}" class="{{ $inputClass }} bg-gray-50 text-gray-500" readonly />
                </div>
                <div>
                    <label for="settings-phone" class="block text-xs font-bold text-gray-800 mb-1.5">Phone</label>
                    <input id="settings-phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="01XXXXXXXXX" class="{{ $inputClass }}" />
                </div>
                <div>
                    <label for="settings-emergency" class="block text-xs font-bold text-gray-800 mb-1.5">Emergency number</label>
                    <input id="settings-emergency" type="tel" name="emergency_phone" value="{{ old('emergency_phone', $user->emergency_phone) }}" class="{{ $inputClass }}" />
                </div>
                <div>
                    <label for="settings-district" class="block text-xs font-bold text-gray-800 mb-1.5">District</label>
                    <input id="settings-district" type="text" name="district" value="{{ old('district', $user->district) }}" class="{{ $inputClass }}" />
                </div>
                <div>
                    <label for="settings-city" class="block text-xs font-bold text-gray-800 mb-1.5">City / area</label>
                    <input id="settings-city" type="text" name="city" value="{{ old('city', $user->city) }}" class="{{ $inputClass }}" />
                </div>
            </div>

            <div>
                <label for="settings-address" class="block text-xs font-bold text-gray-800 mb-1.5">Address</label>
                <textarea id="settings-address" name="address" rows="3" class="{{ $inputClass }} resize-none">{{ old('address', $user->address) }}</textarea>
                <p class="text-xs text-gray-400 mt-1">Used to fill in checkout for you.</p>
            </div>

            <button type="submit" class="px-6 py-2.5 bg-teal-700 hover:bg-teal-800 text-white text-sm font-bold rounded-lg">Save changes</button>
        </form>
    </div>
@endsection
