@props(['slide'])

{{-- A small preview of the slide's image, or the first frame of its video. --}}
@if ($slide->type === App\Enums\SlideType::Image)
    <img
        src="{{ $slide->url() }}"
        alt=""
        loading="lazy"
        {{ $attributes->class('h-12 w-20 rounded-md bg-zinc-100 object-cover dark:bg-zinc-700') }}
    />
@else
    <video
        src="{{ $slide->url() }}#t=0.1"
        preload="metadata"
        muted
        {{ $attributes->class('h-12 w-20 rounded-md bg-zinc-100 object-cover dark:bg-zinc-700') }}
    ></video>
@endif
