/**
 * The right arrow key takes over the placeholder of an empty field as its value.
 *
 * Only where the placeholder is the value that applies while the field is empty, a default or
 * an inherited one: `->fallbackPlaceholder()` marks such an input with
 * `data-fallback-placeholder`. An example or a hint carries no mark, and there the key does
 * what it always does, as it does in a field that holds something, in one that cannot be
 * edited, with a modifier key, and while an input method is composing.
 *
 * A placeholder may follow another field. While Livewire still has a change of the component
 * of the field to send, or waits for an answer about it, the placeholder could be outdated: the
 * value is taken over once the answer is there, unless the field holds something or has lost
 * the focus by then. A request that fails or is cancelled brings no answer, and nothing is
 * taken over.
 *
 * A plain script without imports and without a build: Filament loads it on every panel page,
 * and a bundle imports it for its effect. One listener on the document, as fields come and go
 * with every render. Registered once, also when the script is loaded twice or runs anew.
 */
;(() => {
    if (window.fallbackPlaceholderKey) {
        return
    }

    window.fallbackPlaceholderKey = true

    /**
     * Livewire's actions that have not finished yet. Livewire collects them for a moment before
     * it sends them, and holds one back while a request of its component is on its way.
     */
    const unfinished = new Set()

    /** Livewire's requests that are sent and have no answer yet. */
    const unanswered = new Set()

    /**
     * The fields that wait for an answer, each with the component it is about: a field may be
     * gone by then. One waits only as long as something of its component is unfinished or
     * unanswered.
     */
    const waiting = new Map()

    /** Whether Livewire still has something of the component to send or to get an answer for. */
    const isPending = (component) => [...unfinished, ...unanswered].some((pending) => pending.component.el === component)

    /** The fields that waited for an answer about the component, and do so no longer. */
    const release = (component) => {
        const fields = [...waiting.keys()].filter((field) => waiting.get(field) === component)

        fields.forEach((field) => waiting.delete(field))

        return fields
    }

    // Shown, not just an empty value: a number field also reports '' while it holds a lone
    // minus sign, and a native date field shows no placeholder at all.
    const isOfferedBy = (field) => field.matches?.('[data-fallback-placeholder]:placeholder-shown:read-write')

    /** The root of the Livewire component an element belongs to. What is teleported belongs where its template is. */
    const componentOf = (element) => {
        for (let el = element; el; el = el._x_teleportBack ?? el.parentElement) {
            if (el.hasAttribute('wire:id')) {
                return el
            }
        }

        return null
    }

    const takeOver = (field) => {
        if (!isOfferedBy(field) || document.activeElement !== field) {
            return
        }

        // The component of the field itself: a request of one around it renders this one no differently.
        const component = componentOf(field)

        if (isPending(component)) {
            waiting.set(field, component)

            return
        }

        // Setting the value puts the cursor at its end. Livewire, Alpine and Vue take it over with the event.
        field.value = field.placeholder
        field.dispatchEvent(new Event('input', { bubbles: true }))
    }

    document.addEventListener('keydown', (event) => {
        if (
            event.key !== 'ArrowRight' ||
            event.altKey ||
            event.ctrlKey ||
            event.metaKey ||
            event.shiftKey ||
            event.isComposing ||
            // Safari reports the key that ends a composition as not composing anymore.
            event.keyCode === 229 ||
            event.defaultPrevented ||
            !isOfferedBy(event.target)
        ) {
            return
        }

        event.preventDefault()
        takeOver(event.target)
    })

    const watchLivewire = () => {
        window.Livewire.interceptAction(({ action, onFinish }) => {
            // Livewire cancels a poll while a request is on its way, before this script hears of it: finished already, it would count for good.
            if (action.isCancelled()) {
                return
            }

            unfinished.add(action)
            onFinish(() => {
                // With an answer, its request is still unanswered here. With nothing left, the
                // request was cancelled before Livewire told anyone of it: no answer, as below.
                if (unfinished.delete(action) && !isPending(action.component.el)) {
                    release(action.component.el)
                }
            })
        })

        window.Livewire.interceptMessage(({ message, onSend, onCancel, onError, onFailure, onFinish }) => {
            const forget = () => release(message.component.el)

            // Not before it is sent: a request that is cancelled until then never finishes.
            onSend(() => unanswered.add(message))
            // Without an answer the placeholder is as outdated as before: the key is forgotten.
            onCancel(forget)
            onError(forget)
            onFailure(forget)
            onFinish(() => {
                unanswered.delete(message)
                // A field goes on waiting while more of its component is unsent or on its way.
                release(message.component.el).forEach((field) => takeOver(field))
            })
        })
    }

    // Livewire announces itself before it starts. A script that loads later finds it there.
    if (window.Livewire) {
        watchLivewire()
    } else {
        document.addEventListener('livewire:init', watchLivewire)
    }
})()
