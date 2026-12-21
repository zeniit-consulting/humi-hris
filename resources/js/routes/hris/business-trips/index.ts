import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/hris/business-trips'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/hris/business-trips',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/hris/business-trips'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/hris/business-trips'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/hris/business-trips'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/hris/business-trips'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/hris/business-trips'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/hris/business-trips'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::store
* @see app/Http/Controllers/Hris/BusinessTripController.php:65
* @route '/hris/business-trips'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/hris/business-trips',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::store
* @see app/Http/Controllers/Hris/BusinessTripController.php:65
* @route '/hris/business-trips'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::store
* @see app/Http/Controllers/Hris/BusinessTripController.php:65
* @route '/hris/business-trips'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::store
* @see app/Http/Controllers/Hris/BusinessTripController.php:65
* @route '/hris/business-trips'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::store
* @see app/Http/Controllers/Hris/BusinessTripController.php:65
* @route '/hris/business-trips'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::decision
* @see app/Http/Controllers/Hris/BusinessTripController.php:81
* @route '/hris/business-trips/{trip}/decision'
*/
export const decision = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: decision.url(args, options),
    method: 'post',
})

decision.definition = {
    methods: ["post"],
    url: '/hris/business-trips/{trip}/decision',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::decision
* @see app/Http/Controllers/Hris/BusinessTripController.php:81
* @route '/hris/business-trips/{trip}/decision'
*/
decision.url = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { trip: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { trip: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            trip: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        trip: typeof args.trip === 'object'
        ? args.trip.id
        : args.trip,
    }

    return decision.definition.url
            .replace('{trip}', parsedArgs.trip.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::decision
* @see app/Http/Controllers/Hris/BusinessTripController.php:81
* @route '/hris/business-trips/{trip}/decision'
*/
decision.post = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: decision.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::decision
* @see app/Http/Controllers/Hris/BusinessTripController.php:81
* @route '/hris/business-trips/{trip}/decision'
*/
const decisionForm = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: decision.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::decision
* @see app/Http/Controllers/Hris/BusinessTripController.php:81
* @route '/hris/business-trips/{trip}/decision'
*/
decisionForm.post = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: decision.url(args, options),
    method: 'post',
})

decision.form = decisionForm

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::advance
* @see app/Http/Controllers/Hris/BusinessTripController.php:91
* @route '/hris/business-trips/{trip}/advance'
*/
export const advance = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: advance.url(args, options),
    method: 'post',
})

advance.definition = {
    methods: ["post"],
    url: '/hris/business-trips/{trip}/advance',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::advance
* @see app/Http/Controllers/Hris/BusinessTripController.php:91
* @route '/hris/business-trips/{trip}/advance'
*/
advance.url = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { trip: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { trip: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            trip: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        trip: typeof args.trip === 'object'
        ? args.trip.id
        : args.trip,
    }

    return advance.definition.url
            .replace('{trip}', parsedArgs.trip.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::advance
* @see app/Http/Controllers/Hris/BusinessTripController.php:91
* @route '/hris/business-trips/{trip}/advance'
*/
advance.post = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: advance.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::advance
* @see app/Http/Controllers/Hris/BusinessTripController.php:91
* @route '/hris/business-trips/{trip}/advance'
*/
const advanceForm = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: advance.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::advance
* @see app/Http/Controllers/Hris/BusinessTripController.php:91
* @route '/hris/business-trips/{trip}/advance'
*/
advanceForm.post = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: advance.url(args, options),
    method: 'post',
})

advance.form = advanceForm

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::settlement
* @see app/Http/Controllers/Hris/BusinessTripController.php:100
* @route '/hris/business-trips/{trip}/settlement'
*/
export const settlement = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: settlement.url(args, options),
    method: 'post',
})

settlement.definition = {
    methods: ["post"],
    url: '/hris/business-trips/{trip}/settlement',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::settlement
* @see app/Http/Controllers/Hris/BusinessTripController.php:100
* @route '/hris/business-trips/{trip}/settlement'
*/
settlement.url = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { trip: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { trip: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            trip: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        trip: typeof args.trip === 'object'
        ? args.trip.id
        : args.trip,
    }

    return settlement.definition.url
            .replace('{trip}', parsedArgs.trip.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::settlement
* @see app/Http/Controllers/Hris/BusinessTripController.php:100
* @route '/hris/business-trips/{trip}/settlement'
*/
settlement.post = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: settlement.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::settlement
* @see app/Http/Controllers/Hris/BusinessTripController.php:100
* @route '/hris/business-trips/{trip}/settlement'
*/
const settlementForm = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: settlement.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::settlement
* @see app/Http/Controllers/Hris/BusinessTripController.php:100
* @route '/hris/business-trips/{trip}/settlement'
*/
settlementForm.post = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: settlement.url(args, options),
    method: 'post',
})

settlement.form = settlementForm

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::review
* @see app/Http/Controllers/Hris/BusinessTripController.php:116
* @route '/hris/business-trips/{trip}/review'
*/
export const review = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: review.url(args, options),
    method: 'post',
})

review.definition = {
    methods: ["post"],
    url: '/hris/business-trips/{trip}/review',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::review
* @see app/Http/Controllers/Hris/BusinessTripController.php:116
* @route '/hris/business-trips/{trip}/review'
*/
review.url = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { trip: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { trip: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            trip: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        trip: typeof args.trip === 'object'
        ? args.trip.id
        : args.trip,
    }

    return review.definition.url
            .replace('{trip}', parsedArgs.trip.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::review
* @see app/Http/Controllers/Hris/BusinessTripController.php:116
* @route '/hris/business-trips/{trip}/review'
*/
review.post = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: review.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::review
* @see app/Http/Controllers/Hris/BusinessTripController.php:116
* @route '/hris/business-trips/{trip}/review'
*/
const reviewForm = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: review.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::review
* @see app/Http/Controllers/Hris/BusinessTripController.php:116
* @route '/hris/business-trips/{trip}/review'
*/
reviewForm.post = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: review.url(args, options),
    method: 'post',
})

review.form = reviewForm

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::close
* @see app/Http/Controllers/Hris/BusinessTripController.php:125
* @route '/hris/business-trips/{trip}/close'
*/
export const close = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: close.url(args, options),
    method: 'post',
})

close.definition = {
    methods: ["post"],
    url: '/hris/business-trips/{trip}/close',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::close
* @see app/Http/Controllers/Hris/BusinessTripController.php:125
* @route '/hris/business-trips/{trip}/close'
*/
close.url = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { trip: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { trip: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            trip: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        trip: typeof args.trip === 'object'
        ? args.trip.id
        : args.trip,
    }

    return close.definition.url
            .replace('{trip}', parsedArgs.trip.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::close
* @see app/Http/Controllers/Hris/BusinessTripController.php:125
* @route '/hris/business-trips/{trip}/close'
*/
close.post = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: close.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::close
* @see app/Http/Controllers/Hris/BusinessTripController.php:125
* @route '/hris/business-trips/{trip}/close'
*/
const closeForm = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: close.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::close
* @see app/Http/Controllers/Hris/BusinessTripController.php:125
* @route '/hris/business-trips/{trip}/close'
*/
closeForm.post = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: close.url(args, options),
    method: 'post',
})

close.form = closeForm

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/hris/business-trips/{trip}/letter'
*/
export const letter = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: letter.url(args, options),
    method: 'get',
})

letter.definition = {
    methods: ["get","head"],
    url: '/hris/business-trips/{trip}/letter',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/hris/business-trips/{trip}/letter'
*/
letter.url = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { trip: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { trip: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            trip: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        trip: typeof args.trip === 'object'
        ? args.trip.id
        : args.trip,
    }

    return letter.definition.url
            .replace('{trip}', parsedArgs.trip.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/hris/business-trips/{trip}/letter'
*/
letter.get = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: letter.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/hris/business-trips/{trip}/letter'
*/
letter.head = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: letter.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/hris/business-trips/{trip}/letter'
*/
const letterForm = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: letter.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/hris/business-trips/{trip}/letter'
*/
letterForm.get = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: letter.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/hris/business-trips/{trip}/letter'
*/
letterForm.head = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: letter.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

letter.form = letterForm

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/hris/business-trips/{trip}/receipts/{line}/{file}'
*/
export const receipt = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: receipt.url(args, options),
    method: 'get',
})

receipt.definition = {
    methods: ["get","head"],
    url: '/hris/business-trips/{trip}/receipts/{line}/{file}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/hris/business-trips/{trip}/receipts/{line}/{file}'
*/
receipt.url = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            trip: args[0],
            line: args[1],
            file: args[2],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        trip: typeof args.trip === 'object'
        ? args.trip.id
        : args.trip,
        line: args.line,
        file: args.file,
    }

    return receipt.definition.url
            .replace('{trip}', parsedArgs.trip.toString())
            .replace('{line}', parsedArgs.line.toString())
            .replace('{file}', parsedArgs.file.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/hris/business-trips/{trip}/receipts/{line}/{file}'
*/
receipt.get = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: receipt.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/hris/business-trips/{trip}/receipts/{line}/{file}'
*/
receipt.head = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: receipt.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/hris/business-trips/{trip}/receipts/{line}/{file}'
*/
const receiptForm = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: receipt.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/hris/business-trips/{trip}/receipts/{line}/{file}'
*/
receiptForm.get = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: receipt.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/hris/business-trips/{trip}/receipts/{line}/{file}'
*/
receiptForm.head = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: receipt.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

receipt.form = receiptForm

const businessTrips = {
    index: Object.assign(index, index),
    store: Object.assign(store, store),
    decision: Object.assign(decision, decision),
    advance: Object.assign(advance, advance),
    settlement: Object.assign(settlement, settlement),
    review: Object.assign(review, review),
    close: Object.assign(close, close),
    letter: Object.assign(letter, letter),
    receipt: Object.assign(receipt, receipt),
}

export default businessTrips