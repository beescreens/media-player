@props(['workspace'])

@php
    use App\Enums\SlideshowTransition;
    use App\Enums\SlideshowVisibility;
@endphp

{{--
    The fields of App\Livewire\Forms\SlideshowForm, bound to the component's "form" property, grouped by the
    question they answer: what the slideshow is, who can play it, and how it plays. A visibility that the
    slideshow's workspace does not allow stays visible but disabled, with the reason.
--}}
<div class="flex max-w-lg flex-col gap-10">
    <section class="flex flex-col gap-6">
        <flux:heading size="lg" level="2">{{ __('ui.slideshows.general.sections.details') }}</flux:heading>

        <flux:input wire:model="form.name" :label="__('ui.slideshows.general.name')" required maxlength="255" />

        <flux:textarea
            wire:model="form.description"
            :label="__('ui.slideshows.general.description')"
            rows="3"
            maxlength="2000"
        />
    </section>

    <section class="flex flex-col gap-6">
        <flux:heading size="lg" level="2">{{ __('ui.slideshows.general.sections.visibility') }}</flux:heading>

        <flux:radio.group wire:model="form.visibility" :aria-label="__('ui.slideshows.visibility.label')">
            @foreach (SlideshowVisibility::cases() as $visibility)
                <flux:radio
                    :value="$visibility->value"
                    :label="$visibility->label()"
                    :description="$visibility->isAvailableIn($workspace) ? $visibility->description() : __('ui.slideshows.visibility.shared_only')"
                    :disabled="! $visibility->isAvailableIn($workspace)"
                />
            @endforeach
        </flux:radio.group>

        <flux:error name="form.visibility" />
    </section>

    <section class="flex flex-col gap-6">
        <flux:heading size="lg" level="2">{{ __('ui.slideshows.general.sections.playback') }}</flux:heading>

        <flux:field>
            <flux:label>{{ __('ui.slideshows.general.image_duration') }}</flux:label>

            <flux:input.group class="max-w-48">
                <flux:input
                    type="number"
                    wire:model="form.imageDuration"
                    min="1"
                    :max="config('slideshows.max_duration')"
                    required
                />
                <flux:input.group.suffix>{{ __('ui.slideshows.general.seconds') }}</flux:input.group.suffix>
            </flux:input.group>

            <flux:error name="form.imageDuration" />
        </flux:field>

        <div class="flex flex-col gap-3">
            <flux:field>
                {{-- Flux dims the label of a disabled input; it stays readable, as the checkbox below is still active. --}}
                <flux:label class="opacity-100!">{{ __('ui.slideshows.general.video_duration') }}</flux:label>

                <flux:input.group class="max-w-48">
                    <flux:input
                        type="number"
                        wire:model="form.videoDuration"
                        min="1"
                        :max="config('slideshows.max_duration')"
                        :disabled="$this->form->videoPlaysWhole"
                        :required="! $this->form->videoPlaysWhole"
                    />
                    <flux:input.group.suffix>{{ __('ui.slideshows.general.seconds') }}</flux:input.group.suffix>
                </flux:input.group>

                <flux:error name="form.videoDuration" />
            </flux:field>

            <flux:checkbox wire:model.live="form.videoPlaysWhole" :label="__('ui.slideshows.general.video_whole')" />
        </div>

        <flux:checkbox
            wire:model="form.shuffle"
            :label="__('ui.slideshows.general.shuffle')"
            :description="__('ui.slideshows.general.shuffle_description')"
        />

        <flux:radio.group wire:model="form.transition" :label="__('ui.slideshows.transition.label')">
            @foreach (SlideshowTransition::cases() as $transition)
                <flux:radio :value="$transition->value" :label="$transition->label()" />
            @endforeach
        </flux:radio.group>
    </section>
</div>
