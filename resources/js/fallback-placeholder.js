/**
 * The right arrow key takes over the placeholder of an empty field as its value.
 *
 * Only where the placeholder is the value that applies while the field is empty, a default or
 * an inherited one: `->fallbackPlaceholder()` marks such an input with
 * `data-fallback-placeholder`. An example or a hint carries no mark, and there the key does
 * what it always does, as it does in a field that holds something, in one that cannot be
 * edited, with a modifier key, and while an input method is composing.
 *
 * A placeholder may follow another field. While Livewire still waits for an answer for the
 * component of the field, the placeholder could be outdated: the value is taken over once the
 * answer is there, unless the field holds something or has lost the focus by then. A request
 * that fails or is cancelled brings no answer, and nothing is taken over.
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

    /** Livewire's requests that are sent and have no answer yet. */
    const unanswered = new Set()

    /** The fields that wait for an answer, each with the component it is about: a field may be gone by then. */
    const waiting = new Map()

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

        if ([...unanswered].some((message) => message.component.el === component)) {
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
        window.Livewire.interceptMessage(({ message, onSend, onCancel, onError, onFailure, onFinish }) => {
            /** The fields that waited for the answer about this component, and do so no longer. */
            const release = () => {
                const fields = [...waiting.keys()].filter((field) => waiting.get(field) === message.component.el)

                fields.forEach((field) => waiting.delete(field))

                return fields
            }

            // Not before it is sent: a request that is cancelled until then never finishes.
            onSend(() => unanswered.add(message))
            // Without an answer the placeholder is as outdated as before: the key is forgotten.
            onCancel(release)
            onError(release)
            onFailure(release)
            onFinish(() => {
                unanswered.delete(message)
                // A field goes on waiting while another request of its component is on its way.
                release().forEach((field) => takeOver(field))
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
