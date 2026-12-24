@props([
    'source' => 'list',
    'label' => 'Results',
])

<div>
    {{-- Loading State --}}
    <div
        class="empty"
        role="status"
        x-show="{{ $source }}.busy"
    >
        Loading…
    </div>

    {{-- Error State --}}
    <div
        class="error"
        role="alert"
        x-show="{{ $source }}.error"
    >
        <span x-text="{{ $source }}.error"></span>

        <button
            type="button"
            @click="{{ $source }}.load()"
        >
            Retry
        </button>
    </div>

    {{-- Empty State --}}
    <p
        class="empty"
        x-show="!{{ $source }}.busy && !{{ $source }}.error && !{{ $source }}.total"
    >
        No matching records.
    </p>

    {{-- Pagination --}}
    <nav
        class="pager flex flex-wrap items-center gap-2"
        aria-label="{{ $label }} pages"
        x-show="!{{ $source }}.busy && {{ $source }}.total"
    >
        {{-- Record Count --}}
        <small
            x-text="{{ $source }}.from + '–' + {{ $source }}.to + ' of ' + {{ $source }}.total"
        ></small>

        {{-- Rows Per Page --}}
        <select
            aria-label="{{ $label }} rows per page"
            :value="{{ $source }}.size"
            @change="
                {{ $source }}.size = Number($event.target.value);
                {{ $source }}.load()
            "
        >
            @foreach ([5, 10, 20, 50] as $size)
                <option value="{{ $size }}">
                    {{ $size }} / page
                </option>
            @endforeach
        </select>

        {{-- Pagination Controls --}}
        <div
            class="flex gap-1 flex-wrap"
            x-show="{{ $source }}.last > 1"
        >
            {{-- First Page --}}
            <button
                type="button"
                aria-label="First page"
                :disabled="{{ $source }}.page === 1"
                @click="{{ $source }}.load(1)"
            >
                «
            </button>

            {{-- Previous Page --}}
            <button
                type="button"
                aria-label="Previous page"
                :disabled="{{ $source }}.page === 1"
                @click="{{ $source }}.load({{ $source }}.page - 1)"
            >
                ‹
            </button>

            {{-- Page Numbers --}}
            <template
                x-for="n in {{ $source }}.numbers"
                :key="n"
            >
                <button
                    type="button"
                    :aria-current="n === {{ $source }}.page ? 'page' : null"
                    @click="{{ $source }}.load(n)"
                    x-text="n"
                ></button>
            </template>

            {{-- Next Page --}}
            <button
                type="button"
                aria-label="Next page"
                :disabled="{{ $source }}.page === {{ $source }}.last"
                @click="{{ $source }}.load({{ $source }}.page + 1)"
            >
                ›
            </button>

            {{-- Last Page --}}
            <button
                type="button"
                aria-label="Last page"
                :disabled="{{ $source }}.page === {{ $source }}.last"
                @click="{{ $source }}.load({{ $source }}.last)"
            >
                »
            </button>
        </div>
    </nav>
</div>