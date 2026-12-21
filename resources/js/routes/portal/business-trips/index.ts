import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Hris\BusinessTripController::store
* @see app/Http/Controllers/Hris/BusinessTripController.php:65
* @route '/portal/business-trips'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/portal/business-trips',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::store
* @see app/Http/Controllers/Hris/BusinessTripController.php:65
* @route '/portal/business-trips'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::store
* @see app/Http/Controllers/Hris/BusinessTripController.php:65
* @route '/portal/business-trips'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::store
* @see app/Http/Controllers/Hris/BusinessTripController.php:65
* @route '/portal/business-trips'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::store
* @see app/Http/Controllers/Hris/BusinessTripController.php:65
* @route '/portal/business-trips'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::settlement
* @see app/Http/Controllers/Hris/BusinessTripController.php:100
* @route '/portal/business-trips/{trip}/settlement'
*/
export const settlement = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: settlement.url(args, options),
    method: 'post',
})

settlement.definition = {
    methods: ["post"],
    url: '/portal/business-trips/{trip}/settlement',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::settlement
* @see app/Http/Controllers/Hris/BusinessTripController.php:100
* @route '/portal/business-trips/{trip}/settlement'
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
* @route '/portal/business-trips/{trip}/settlement'
*/
settlement.post = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: settlement.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::settlement
* @see app/Http/Controllers/Hris/BusinessTripController.php:100
* @route '/portal/business-trips/{trip}/settlement'
*/
const settlementForm = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: settlement.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::settlement
* @see app/Http/Controllers/Hris/BusinessTripController.php:100
* @route '/portal/business-trips/{trip}/settlement'
*/
settlementForm.post = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: settlement.url(args, options),
    method: 'post',
})

settlement.form = settlementForm

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/portal/business-trips/{trip}/letter'
*/
export const letter = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: letter.url(args, options),
    method: 'get',
})

letter.definition = {
    methods: ["get","head"],
    url: '/portal/business-trips/{trip}/letter',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/portal/business-trips/{trip}/letter'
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
* @route '/portal/business-trips/{trip}/letter'
*/
letter.get = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: letter.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/portal/business-trips/{trip}/letter'
*/
letter.head = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: letter.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/portal/business-trips/{trip}/letter'
*/
const letterForm = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: letter.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/portal/business-trips/{trip}/letter'
*/
letterForm.get = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: letter.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/portal/business-trips/{trip}/letter'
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
* @route '/portal/business-trips/{trip}/receipts/{line}/{file}'
*/
export const receipt = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: receipt.url(args, options),
    method: 'get',
})

receipt.definition = {
    methods: ["get","head"],
    url: '/portal/business-trips/{trip}/receipts/{line}/{file}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/portal/business-trips/{trip}/receipts/{line}/{file}'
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
* @route '/portal/business-trips/{trip}/receipts/{line}/{file}'
*/
receipt.get = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: receipt.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/portal/business-trips/{trip}/receipts/{line}/{file}'
*/
receipt.head = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: receipt.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/portal/business-trips/{trip}/receipts/{line}/{file}'
*/
const receiptForm = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: receipt.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/portal/business-trips/{trip}/receipts/{line}/{file}'
*/
receiptForm.get = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: receipt.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/portal/business-trips/{trip}/receipts/{line}/{file}'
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
    store: Object.assign(store, store),
    settlement: Object.assign(settlement, settlement),
    letter: Object.assign(letter, letter),
    receipt: Object.assign(receipt, receipt),
}

export default businessTrips