{{--
    Column pinning for every admin table: a pin icon in each column heading keeps that column fixed at
    the left while the table is scrolled sideways. What is pinned is remembered in this browser, per page.
    Filament has no such feature, so this adds it on top of the rendered table (it only restyles cells).
--}}
<style>
    .siwapas-pin-button {
        position: absolute;
        inset-inline-end: 0.25rem;
        top: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 1.5rem;
        height: 1.5rem;
        margin-top: -0.75rem;
        border-radius: 0.375rem;
        color: rgb(var(--gray-400));
        opacity: 0.55;
        cursor: pointer;
        transition: opacity 0.1s, color 0.1s, background-color 0.1s;
    }

    th:hover > .siwapas-pin-button,
    .siwapas-pin-button:focus-visible,
    .siwapas-pin-button[aria-pressed='true'] {
        opacity: 1;
    }

    .siwapas-pin-button:hover {
        color: rgb(var(--gray-700));
        background-color: rgb(var(--gray-100));
    }

    .siwapas-pin-button[aria-pressed='true'] {
        color: rgb(var(--primary-700));
        background-color: rgb(var(--primary-50));
    }

    .siwapas-pin-button svg {
        width: 1rem;
        height: 1rem;
        fill: none;
        stroke: currentColor;
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .siwapas-pin-button[aria-pressed='true'] svg {
        fill: currentColor;
    }

    th.siwapas-pin-host {
        position: relative;
        padding-inline-end: 2rem;
    }

    /* !important: Filament makes the first cell of a selected row position: relative. */
    .siwapas-pinned {
        position: sticky !important;
        z-index: 2;
        background-color: #fff;
    }

    th.siwapas-pinned {
        z-index: 3;
        background-color: rgb(var(--gray-50));
    }

    tr:hover > td.siwapas-pinned,
    tr.bg-gray-50 > td.siwapas-pinned {
        background-color: rgb(var(--gray-50));
    }

    .siwapas-pinned-last {
        box-shadow: 4px 0 6px -4px rgba(15, 23, 42, 0.25);
    }
</style>
<script>
    (() => {
        if (window.siwapasTablePin) {
            return
        }

        window.siwapasTablePin = true

        const storageKey = 'siwapas.pinned-columns:' + location.pathname.replace(/\/\d+/g, '/#')
        const pinIcon =
            '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 17v5"/><path d="M9 10.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24V16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z"/></svg>'

        const load = () => {
            try {
                const saved = JSON.parse(localStorage.getItem(storageKey) || '[]')

                return Array.isArray(saved) ? saved : []
            } catch (error) {
                return []
            }
        }

        const save = (names) => {
            try {
                localStorage.setItem(storageKey, JSON.stringify(names))
            } catch (error) {
                // Storage can be blocked; the pin then lasts until the page is reloaded.
            }
        }

        let pinned = load()

        const nameOf = (th) => {
            const match = [...th.classList].find((name) => name.startsWith('fi-table-header-cell-'))

            return match ? match.replace('fi-table-header-cell-', '') : null
        }

        const headerRowOf = (table) =>
            [...table.querySelectorAll('thead tr')].find((row) => row.querySelector('th[class*="fi-table-header-cell-"]'))

        const unpin = (cell) => {
            cell.classList.remove('siwapas-pinned', 'siwapas-pinned-last')
            cell.style.removeProperty('left')
        }

        const decorate = (table) => {
            const headerRow = headerRowOf(table)

            if (!headerRow) {
                return
            }

            const headers = [...headerRow.children]

            headers.forEach((th) => {
                const name = nameOf(th)
                let button = th.querySelector(':scope > .siwapas-pin-button')

                if (!name) {
                    return
                }

                th.classList.add('siwapas-pin-host')

                if (!button) {
                    const label = th.textContent.trim()

                    button = document.createElement('button')
                    button.type = 'button'
                    button.className = 'siwapas-pin-button'
                    button.dataset.column = name
                    button.dataset.label = label
                    button.innerHTML = pinIcon
                    th.appendChild(button)
                }

                const isPinned = pinned.includes(name)

                button.setAttribute('aria-pressed', isPinned ? 'true' : 'false')
                button.setAttribute('aria-label', (isPinned ? 'Lepas sematan kolom ' : 'Sematkan kolom ') + button.dataset.label)
                button.title = isPinned ? 'Lepas sematan kolom' : 'Sematkan kolom di kiri'
            })

            const selectionIndex = headers.findIndex((th) => th.classList.contains('fi-ta-selection-cell'))
            const pinnedIndexes = headers
                .map((th, index) => (pinned.includes(nameOf(th)) ? index : -1))
                .filter((index) => index >= 0)
            const toPin = new Set(pinnedIndexes)

            if (pinnedIndexes.length && selectionIndex >= 0) {
                toPin.add(selectionIndex)
            }

            const offsets = new Map()
            let left = 0

            headers.forEach((th, index) => {
                if (toPin.has(index)) {
                    offsets.set(index, left)
                    left += th.getBoundingClientRect().width
                }
            })

            const lastIndex = Math.max(...offsets.keys(), -1)

            table.querySelectorAll('tr').forEach((row) => {
                if (row.children.length !== headers.length) {
                    return
                }

                ;[...row.children].forEach((cell, index) => {
                    if (!offsets.has(index)) {
                        unpin(cell)

                        return
                    }

                    cell.classList.add('siwapas-pinned')
                    cell.classList.toggle('siwapas-pinned-last', index === lastIndex)
                    cell.style.left = offsets.get(index) + 'px'
                })
            })
        }

        let queued = false
        const observer = new MutationObserver(() => schedule())

        const observe = () =>
            observer.observe(document.body, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ['class', 'style'],
            })

        const run = () => {
            queued = false
            observer.disconnect()
            document.querySelectorAll('table.fi-ta-table').forEach(decorate)
            observe()
        }

        function schedule() {
            if (!queued) {
                queued = true
                requestAnimationFrame(run)
            }
        }

        document.addEventListener('click', (event) => {
            const button = event.target.closest('.siwapas-pin-button')

            if (!button) {
                return
            }

            event.preventDefault()
            event.stopPropagation()

            const name = button.dataset.column

            pinned = pinned.includes(name) ? pinned.filter((item) => item !== name) : [...pinned, name]
            save(pinned)
            schedule()
        })

        window.addEventListener('resize', schedule)
        document.addEventListener('DOMContentLoaded', schedule)
        schedule()
    })()
</script>
