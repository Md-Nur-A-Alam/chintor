@use('App\Support\Localization')
@use('App\Support\OlympiadConcepts')

{{--
    The animated solution of one question (see OlympiadAnimations): the
    question, an answer check, the step player with its figure scene and
    read-aloud controls, then the answer, key idea and links. The figure and
    player are drawn by resources/js/olympiad-scene.js from the JSON below.
    Step texts are written in Bangla.
--}}
@php
    $region = app()->getLocale() === 'bn' && isset($animation['source']['region']) ? $animation['source']['region'] : ($question->set_name ? $question->translate('set_name') : __("site.olympiad.rounds.{$question->round}.name"));
    $category = __("site.olympiad.categories.{$question->category}.name");
    $round = __("site.olympiad.rounds.{$question->round}.name");
    $number = Localization::digits($question->number);
    $title = __('site.olympiad.animated.title', ['region' => $region, 'number' => $number]);
    $concept = $question->main_concept;
    $payload = [
        'bangla' => app()->getLocale() === 'bn',
        'answer' => $animation['answer'],
        'answer_text' => $animation['answer_text'],
        'hint' => $animation['hint'],
        'key_idea' => $animation['key_idea'],
        'scene' => $animation['scene'],
        'labels' => collect(['question', 'step', 'next', 'again', 'play', 'pause', 'need_number', 'correct', 'wrong', 'copied', 'share_message'])
            ->mapWithKeys(fn (string $key): array => [$key => __("site.olympiad.animated.{$key}")])
            ->put('answer', __('site.olympiad.solution.answer'))
            ->put('share_text', __('site.olympiad.animated.share_message'))
            ->all(),
    ];
    $button = 'inline-flex h-10 cursor-pointer items-center justify-center rounded-full px-4 text-sm font-semibold transition disabled:pointer-events-none disabled:opacity-40';
@endphp

<x-layouts.app :title="$title" :description="__('site.olympiad.animated.description', ['year' => Localization::digits($question->year), 'category' => $category, 'round' => $region])" :image="$poster">
@vite('resources/js/olympiad-scene.js')
<x-site.olympiad-shell active="questions">
    <div class="container-page py-8 lg:py-12" data-olympiad-solution>
        <script type="application/json">@json($payload)</script>

        <p class="flex flex-wrap items-center gap-1.5 text-sm font-semibold text-ink-muted">
            <span class="rounded-full bg-brand-soft px-2.5 py-0.5 text-brand">BdMO {{ Localization::digits($question->year) }}</span>
            <span>{{ $category }}</span>
            <span aria-hidden="true">·</span>
            <span>{{ $round }}</span>
            <span aria-hidden="true">·</span>
            <span>{{ $region }}</span>
            <span aria-hidden="true">·</span>
            <span class="text-accent-ink">{{ __('site.olympiad.number', ['number' => $number]) }}</span>
        </p>
        <h1 class="mt-2 text-2xl font-bold text-ink sm:text-3xl">{{ $title }}</h1>
        <ul class="mt-3 flex flex-wrap gap-2 text-sm font-semibold" lang="bn">
            <li class="rounded-full bg-surface-muted px-3 py-1 text-ink-muted ring-1 ring-line">{{ $animation['topic'] }}</li>
            <li class="rounded-full bg-accent-soft px-3 py-1 text-accent-ink">★ {{ $animation['tier'] }}</li>
        </ul>

        <section class="mt-6 rounded-[1.5rem] bg-surface p-5 shadow-card ring-1 ring-line sm:p-6">
            <div class="text-lg leading-relaxed text-ink" lang="{{ app()->getLocale() === 'en' && $question->text_en ? 'en' : 'bn' }}">{!! nl2br(e($question->text())) !!}</div>
            @if ($question->figureUrls() !== [])
                <div class="mt-4 flex flex-wrap gap-3">
                    @foreach ($question->figureUrls() as $figure)
                        <img src="{{ $figure }}" alt="{{ __('site.olympiad.figure') }}" class="max-h-56 w-auto rounded-xl bg-white p-2 ring-1 ring-line">
                    @endforeach
                </div>
            @endif

            <form data-part="try" class="mt-5 grid gap-2">
                <label for="try-answer" class="font-bold text-ink">{{ __('site.olympiad.animated.try') }}</label>
                <div class="flex flex-wrap gap-2">
                    <input id="try-answer" data-part="try-input" inputmode="decimal" autocomplete="off" placeholder="{{ __('site.olympiad.animated.try_placeholder') }}" class="h-11 min-w-0 flex-1 rounded-full bg-surface-muted px-4 text-ink ring-1 ring-line focus:ring-2 focus:ring-brand focus:outline-none">
                    <button type="submit" class="{{ $button }} h-11 bg-brand px-5 text-brand-ink hover:opacity-90">{{ __('site.olympiad.animated.check') }}</button>
                </div>
                <p data-part="feedback" aria-live="polite" class="min-h-6 font-semibold data-[state=no]:text-accent-ink data-[state=ok]:text-brand"></p>
                <button type="button" data-part="skip" class="w-fit cursor-pointer text-sm font-semibold text-brand underline underline-offset-4">{{ __('site.olympiad.animated.skip') }}</button>
            </form>
        </section>

        <section data-part="player" class="mt-6 grid scroll-mt-28 gap-6 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)] lg:items-start">
            <figure class="rounded-[1.5rem] bg-white bg-[radial-gradient(#cfe6e4_1px,transparent_1px)] bg-[length:22px_22px] p-4 shadow-card ring-1 ring-line lg:sticky lg:top-28">
                <svg data-part="figure" role="img" aria-label="{{ __('site.olympiad.animated.figure') }}"></svg>
            </figure>

            <div class="grid content-start gap-4" lang="bn">
                @if (app()->getLocale() === 'en')
                    <p class="text-xs text-ink-subtle" lang="en">{{ __('site.olympiad.solution.bangla_only') }}</p>
                @endif
                <p data-part="count" class="text-sm font-semibold text-ink-subtle"></p>
                <h2 data-part="title" class="text-xl font-bold text-ink"></h2>
                <p data-part="say" class="text-lg leading-relaxed text-ink"></p>
                <p><span data-part="eq" class="inline-block rounded-xl bg-accent-soft px-4 py-2 text-xl font-extrabold text-accent-ink"></span></p>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" data-part="prev" class="{{ $button }} bg-surface-muted text-ink ring-1 ring-line">{{ __('site.olympiad.animated.prev') }}</button>
                    <button type="button" data-part="next" class="{{ $button }} bg-brand text-brand-ink hover:opacity-90">{{ __('site.olympiad.animated.next') }}</button>
                    <button type="button" data-part="play" class="{{ $button }} bg-surface-muted text-ink ring-1 ring-line">{{ __('site.olympiad.animated.play') }}</button>
                    <div data-part="dots" class="ms-auto flex gap-1.5 [&>button]:size-3 [&>button]:cursor-pointer [&>button]:rounded-full [&>button]:bg-line-strong [&>button.is-on]:scale-125 [&>button.is-on]:bg-accent"></div>
                </div>

                <div data-part="voice" hidden class="flex flex-wrap items-center gap-2">
                    <button type="button" data-part="speak" class="{{ $button }} bg-surface-muted text-ink ring-1 ring-line [&.is-speaking]:bg-accent [&.is-speaking]:text-on-accent">{{ __('site.olympiad.animated.listen') }}</button>
                    <button type="button" data-part="voice-settings" aria-expanded="false" class="{{ $button }} bg-surface-muted text-ink ring-1 ring-line">{{ __('site.olympiad.animated.voice_settings') }}</button>
                    <div data-part="voice-panel" hidden class="grid w-full gap-2 rounded-2xl bg-surface-muted p-3 text-sm text-ink ring-1 ring-line">
                        <label>{{ __('site.olympiad.animated.speed') }}:
                            <select data-part="rate" class="rounded-lg bg-surface px-2 py-1 ring-1 ring-line">
                                <option value="0.8">{{ __('site.olympiad.animated.slow') }}</option>
                                <option value="1">{{ __('site.olympiad.animated.normal') }}</option>
                                <option value="1.2">{{ __('site.olympiad.animated.fast') }}</option>
                            </select>
                        </label>
                        <label>{{ __('site.olympiad.animated.voice') }}: <select data-part="voice-list" class="max-w-full rounded-lg bg-surface px-2 py-1 ring-1 ring-line"></select></label>
                        <label class="flex items-center gap-2"><input type="checkbox" data-part="auto-read"> {{ __('site.olympiad.animated.auto_read') }}</label>
                    </div>
                </div>

                <div>
                    <h3 class="text-sm font-bold text-ink-muted">{{ __('site.olympiad.animated.steps') }}</h3>
                    <ol data-part="log" class="mt-2 grid gap-1 text-sm [&>li]:border-s-4 [&>li]:border-line [&>li]:ps-3 [&>li]:text-ink-subtle [&>li.is-done]:border-brand [&>li.is-done]:text-ink [&>li.is-on]:border-accent [&>li.is-on]:bg-accent-soft [&>li.is-on]:font-semibold [&>li.is-on]:text-ink [&_button]:w-full [&_button]:cursor-pointer [&_button]:py-1 [&_button]:text-start"></ol>
                </div>
            </div>
        </section>

        <section data-part="answer" hidden class="mt-6 grid gap-2 rounded-[1.5rem] bg-surface p-5 shadow-card ring-2 ring-accent sm:p-6" lang="bn">
            <h2 class="flex items-center gap-3 font-bold text-ink">
                {{ __('site.olympiad.solution.answer') }}
                <button type="button" data-part="speak-answer" hidden class="{{ $button }} h-8 bg-surface-muted px-3 text-ink ring-1 ring-line [&.is-speaking]:bg-accent [&.is-speaking]:text-on-accent">{{ __('site.olympiad.animated.listen') }}</button>
            </h2>
            <p class="text-3xl font-extrabold text-accent-ink">{{ $animation['answer_text'] }}</p>
            <p><b>{{ __('site.olympiad.animated.key_idea') }}:</b> {{ $animation['key_idea'] }}</p>
            <p><b>{{ __('site.olympiad.animated.trick') }}:</b> {{ $animation['trick'] }}</p>
            <p class="text-ink-muted">{{ $animation['check'] }}</p>
        </section>

        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            @if ($concept && OlympiadConcepts::exists($concept))
                <div class="rounded-[1.5rem] bg-surface p-5 shadow-card ring-1 ring-line">
                    <h2 class="font-bold text-ink">{{ __('site.olympiad.animated.more_title') }}</h2>
                    <p class="mt-1 mb-3 text-ink-muted">{{ __('site.olympiad.animated.more_text') }}</p>
                    <x-button variant="brand" size="sm" :href="Localization::route('olympiad.topics.show', ['concept' => $concept])">{{ __('site.olympiad.animated.more_button') }} · {{ OlympiadConcepts::name($concept) }}</x-button>
                </div>
            @endif
            <div class="rounded-[1.5rem] bg-surface p-5 shadow-card ring-1 ring-line">
                <h2 class="font-bold text-ink">{{ __('site.olympiad.animated.share_title') }}</h2>
                <p class="mt-1 mb-3 text-ink-muted">{{ __('site.olympiad.animated.share_text') }}</p>
                <x-button size="sm" data-part="share">{{ __('site.olympiad.animated.share') }}</x-button>
            </div>
        </div>

        <p class="mt-6 text-xs text-ink-subtle">{{ __('site.olympiad.animated.source') }}</p>
    </div>
</x-site.olympiad-shell>
</x-layouts.app>
