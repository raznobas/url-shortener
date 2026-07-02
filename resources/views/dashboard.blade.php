<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Короткие ссылки
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Создавайте ссылки здесь. Детальная статистика переходов доступна в панели Filament.
                </p>
            </div>

            <a
                href="{{ route('filament.admin.resources.short-links.index') }}"
                class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
            >
                Открыть статистику
            </a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            <section class="bg-white shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-base font-semibold text-gray-900">Создать короткую ссылку</h3>

                    <form method="POST" action="{{ route('dashboard.short-links.store') }}" class="mt-5 flex flex-col gap-4 lg:flex-row">
                        @csrf

                        <div class="min-w-0 flex-1">
                            <x-input-label for="original_url" value="Оригинальный URL" />
                            <x-text-input
                                id="original_url"
                                name="original_url"
                                type="url"
                                class="mt-1 block w-full"
                                value="{{ old('original_url') }}"
                                placeholder="https://example.com/page"
                                required
                            />
                            <x-input-error :messages="$errors->get('original_url')" class="mt-2" />
                        </div>

                        <div class="flex items-end">
                            <x-primary-button class="h-10">
                                Создать
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </section>

            <section class="bg-white shadow-sm sm:rounded-lg">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h3 class="text-base font-semibold text-gray-900">Ваши ссылки</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Оригинальный URL</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Короткий URL</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Переходы</th>
                                <th class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Действия</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($shortLinks as $shortLink)
                                <tr>
                                    <td class="max-w-xl px-6 py-4 text-sm text-gray-900">
                                        <a href="{{ $shortLink->original_url }}" class="break-all hover:text-indigo-600" target="_blank" rel="noopener noreferrer">
                                            {{ $shortLink->original_url }}
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        <a href="{{ $shortLink->short_url }}" class="font-medium text-indigo-600 hover:text-indigo-800" target="_blank" rel="noopener noreferrer">
                                            {{ $shortLink->short_url }}
                                        </a>
                                        <div class="mt-1 text-xs text-gray-500">{{ $shortLink->code }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-700">
                                        {{ $shortLink->clicks_count }}
                                    </td>
                                    <td class="px-6 py-4 text-right text-sm">
                                        <div class="flex justify-end gap-3">
                                            <a
                                                href="{{ route('filament.admin.resources.short-links.view', ['record' => $shortLink]) }}"
                                                class="font-medium text-indigo-600 hover:text-indigo-800"
                                            >
                                                Статистика
                                            </a>

                                            <form method="POST" action="{{ route('dashboard.short-links.destroy', $shortLink) }}">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit" class="font-medium text-red-600 hover:text-red-800">
                                                    Удалить
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-10 text-center text-sm text-gray-500">
                                        Ссылок пока нет.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($shortLinks->hasPages())
                    <div class="border-t border-gray-100 px-6 py-4">
                        {{ $shortLinks->links() }}
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
