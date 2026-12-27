{{-- Filters the sidebar menu while typing: groups open up, items that do not match are hidden. --}}
<div
    x-data="{
        query: '',
        saved: null,
        noMatch: false,
        items() {
            return this.$root.closest('.fi-sidebar-nav').querySelectorAll('.fi-sidebar-group')
        },
        filter() {
            const term = this.query.trim().toLowerCase()
            const groups = this.items()

            if (term === '') {
                this.reset(groups)

                return
            }

            if (this.saved === null) {
                this.saved = [...($store.sidebar.collapsedGroups ?? [])]
            }

            $store.sidebar.collapsedGroups = []

            let visible = 0

            groups.forEach((group) => {
                const label = (group.querySelector('.fi-sidebar-group-label')?.textContent ?? '').toLowerCase()
                const groupMatches = label.includes(term)
                let shown = 0

                group.querySelectorAll('.fi-sidebar-item').forEach((item) => {
                    const match = groupMatches || item.textContent.toLowerCase().includes(term)
                    item.style.display = match ? '' : 'none'
                    shown += match ? 1 : 0
                })

                group.style.display = shown > 0 ? '' : 'none'
                visible += shown
            })

            this.noMatch = visible === 0
        },
        reset(groups) {
            groups.forEach((group) => {
                group.style.display = ''
                group.querySelectorAll('.fi-sidebar-item').forEach((item) => (item.style.display = ''))
            })

            if (this.saved !== null) {
                $store.sidebar.collapsedGroups = this.saved
                this.saved = null
            }

            this.noMatch = false
        },
        open() {
            const link = [...this.items()]
                .filter((group) => group.style.display !== 'none')
                .flatMap((group) => [...group.querySelectorAll('.fi-sidebar-item')])
                .find((item) => item.style.display !== 'none')
                ?.querySelector('a')

            link?.click()
        },
        clear() {
            this.query = ''
            this.filter()
        },
    }"
    x-show="$store.sidebar.isOpen"
    x-cloak
>
    <label class="block" style="position: relative;">
        <span class="sr-only">Cari menu</span>
        <svg class="pointer-events-none text-gray-400" style="position: absolute; left: 0.75rem; top: 50%; width: 1.25rem; height: 1.25rem; transform: translateY(-50%);" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
        </svg>
        <input
            type="search"
            x-model="query"
            x-on:input="filter()"
            x-on:keydown.enter.prevent="open()"
            x-on:keydown.escape="clear()"
            placeholder="Cari menu…"
            autocomplete="off"
            class="block w-full rounded-lg border-0 bg-white py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-primary-600"
            style="padding-inline-start: 2.5rem; padding-inline-end: 0.75rem;"
        />
    </label>

    <p x-show="noMatch" x-cloak class="px-2 pt-3 text-sm text-gray-500">Menu tidak ditemukan.</p>
</div>
