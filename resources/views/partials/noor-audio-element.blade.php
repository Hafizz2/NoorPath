{{-- The <audio> behind a noorAudio() player. $src is an Alpine expression. Only one recording plays at a time. --}}
{{-- x-on: rather than @ here: Blade reads "@error" as its own directive. --}}
<audio x-ref="audio" :src="{{ $src }}" preload="metadata"
    x-on:play="playing = true; $dispatch('noor-audio-play', $el)"
    x-on:pause="playing = false" x-on:ended="playing = false"
    x-on:timeupdate="current = $el.currentTime"
    x-on:loadedmetadata="duration = $el.duration"
    x-on:error="failed = true"
    x-on:noor-audio-play.window="if ($event.detail !== $el) $el.pause()"></audio>
