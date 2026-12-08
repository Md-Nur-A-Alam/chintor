@use('App\Support\Districts')

{{--
    District and upazila fields with type-ahead suggestions (Bangla or
    English). Submits "district" (the English key) and "upazila" (free
    text, suggested from the chosen district). Fires "district-changed".
--}}
@props([
    'district' => null,
    'upazila' => null,
    'districtLabel',
    'upazilaLabel',
    'required' => false,
])

@php
    $inputClasses = 'h-11 w-full rounded-xl bg-surface px-3.5 text-ink ring-1 ring-line-strong outline-none ring-inset placeholder:text-ink-subtle focus:ring-2 focus:ring-focus';
    $listClasses = 'absolute inset-x-0 top-full z-30 mt-1 max-h-64 overflow-y-auto overscroll-contain rounded-xl bg-surface p-1 shadow-card ring-1 ring-line';
    $optionClasses = 'flex w-full cursor-pointer items-baseline justify-between gap-3 rounded-lg px-3 py-2 text-left text-sm';
    $picker = [
        'districts' => Districts::forPicker(),
        'district' => (string) old('district', $district),
        'upazila' => (string) old('upazila', $upazila),
        'locale' => app()->getLocale(),
    ];
@endphp

<div x-data="locationPicker(@js($picker))" x-id="['district', 'upazila']" {{ $attributes->class(['contents']) }}>
    <div class="grid gap-1.5">
        <label :for="$id('district')" class="text-sm font-medium text-ink">
            {{ $districtLabel }}
            @if ($required)
                <span class="text-accent-ink" aria-hidden="true">*</span>
            @endif
        </label>

        <div class="relative" @click.outside="districtOpen = false">
            <input type="hidden" name="district" :value="districtKey">
            <input
                :id="$id('district')"
                type="text"
                role="combobox"
                autocomplete="off"
                aria-autocomplete="list"
                :aria-expanded="districtOpen"
                :aria-controls="$id('district') + '-list'"
                :aria-activedescendant="districtOpen && districtMatches.length ? $id('district') + '-option-' + districtActive : null"
                x-model="districtQuery"
                @input="typeDistrict()"
                @focus="openDistricts()"
                @keydown="districtKeydown($event)"
                @blur="settleDistrict()"
                placeholder="{{ __('site.location.district_placeholder') }}"
                @if ($required) required @endif
                @class([$inputClasses, 'ring-accent-ink' => $errors->has('district')])
            >

            <ul x-show="districtOpen" x-cloak :id="$id('district') + '-list'" role="listbox" class="{{ $listClasses }}">
                <template x-for="(entry, index) in districtMatches" :key="entry.key">
                    <li
                        :id="$id('district') + '-option-' + index"
                        role="option"
                        :aria-selected="entry.key === districtKey"
                        @mousedown.prevent="chooseDistrict(entry)"
                        @mouseenter="districtActive = index"
                        class="{{ $optionClasses }}"
                        :class="index === districtActive ? 'bg-brand-soft text-ink' : 'text-ink'"
                    >
                        <span class="font-medium" x-text="primary(entry)"></span>
                        <span class="text-xs text-ink-subtle" x-text="secondary(entry)"></span>
                    </li>
                </template>
                <li x-show="districtMatches.length === 0" class="px-3 py-2 text-sm text-ink-subtle">{{ __('site.location.no_district') }}</li>
            </ul>
        </div>

        @error('district')
            <p class="text-sm text-accent-ink">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-1.5">
        <label :for="$id('upazila')" class="text-sm font-medium text-ink">{{ $upazilaLabel }}</label>

        <div class="relative" @click.outside="upazilaOpen = false">
            <input
                :id="$id('upazila')"
                type="text"
                name="upazila"
                role="combobox"
                autocomplete="off"
                aria-autocomplete="list"
                maxlength="50"
                :aria-expanded="upazilaOpen && upazilaMatches.length > 0"
                :aria-controls="$id('upazila') + '-list'"
                :aria-activedescendant="upazilaOpen && upazilaMatches.length ? $id('upazila') + '-option-' + upazilaActive : null"
                x-model="upazilaQuery"
                @input="upazilaOpen = true; upazilaActive = 0"
                @focus="upazilaOpen = true; upazilaActive = 0"
                @keydown="upazilaKeydown($event)"
                @blur="upazilaOpen = false"
                :placeholder="districtKey ? @js(__('site.location.upazila_placeholder')) : @js(__('site.location.district_first'))"
                @class([$inputClasses, 'ring-accent-ink' => $errors->has('upazila')])
            >

            <ul x-show="upazilaOpen && upazilaMatches.length > 0" x-cloak :id="$id('upazila') + '-list'" role="listbox" class="{{ $listClasses }}">
                <template x-for="(option, index) in upazilaMatches" :key="option.en">
                    <li
                        :id="$id('upazila') + '-option-' + index"
                        role="option"
                        :aria-selected="primary(option) === upazilaQuery"
                        @mousedown.prevent="chooseUpazila(option)"
                        @mouseenter="upazilaActive = index"
                        class="{{ $optionClasses }}"
                        :class="index === upazilaActive ? 'bg-brand-soft text-ink' : 'text-ink'"
                    >
                        <span class="font-medium" x-text="primary(option)"></span>
                        <span class="text-xs text-ink-subtle" x-text="secondary(option)"></span>
                    </li>
                </template>
            </ul>
        </div>

        @error('upazila')
            <p class="text-sm text-accent-ink">{{ $message }}</p>
        @enderror
    </div>
</div>
