@php
    use App\Enums\SlideshowTransition;
    use App\Enums\SlideshowVisibility;
    use App\Livewire\Forms\SlideshowForm;
@endphp

{{-- The fields of App\Livewire\Forms\SlideshowForm, bound to the component's "form" property. --}}
<div class="flex max-w-lg flex-col gap-6">
    <flux:input wire:model="form.name" :label="__('ui.slideshows.general.name')" required maxlength="255" />

    <flux:textarea
        wire:model="form.description"
        :label="__('ui.slideshows.general.description')"
        rows="3"
        maxlength="2000"
    />

    <flux:radio.group wire:model="form.visibility" :label="__('ui.slideshows.visibility.label')">
        @foreach (SlideshowVisibility::cases() as $visibility)
            <flux:radio
                :value="$visibility->value"
                :label="$visibility->label()"
                :description="$visibility->description()"
            />
        @endforeach
    </flux:radio.group>

    <flux:input
        type="number"
        wire:model="form.imageDuration"
        :label="__('ui.slideshows.general.image_duration')"
        :description:trailing="__('ui.slideshows.general.seconds')"
        min="1"
        :max="config('slideshows.max_duration')"
        required
        class="max-w-40"
    />

    <div class="flex flex-col gap-3">
        <flux:radio.group wire:model.live="form.videoDurationMode" :label="__('ui.slideshows.general.video_duration')">
            <flux:radio :value="SlideshowForm::VIDEO_FULL" :label="__('ui.slideshows.general.video_full')" />
            <flux:radio :value="SlideshowForm::VIDEO_FIXED" :label="__('ui.slideshows.general.video_fixed')" />
        </flux:radio.group>

        @if ($this->form->videoDurationMode === SlideshowForm::VIDEO_FIXED)
            <flux:input
                type="number"
                wire:model="form.videoDuration"
                :aria-label="__('ui.slideshows.general.video_duration')"
                :description:trailing="__('ui.slideshows.general.seconds')"
                min="1"
                :max="config('slideshows.max_duration')"
                required
                class="max-w-40"
            />
        @endif
    </div>

    <flux:radio.group wire:model="form.transition" :label="__('ui.slideshows.transition.label')">
        @foreach (SlideshowTransition::cases() as $transition)
            <flux:radio :value="$transition->value" :label="$transition->label()" />
        @endforeach
    </flux:radio.group>
</div>
