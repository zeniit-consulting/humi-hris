import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/portal/business-trips'
*/
const index6f92627f8a39e8066b88b94da677668b = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index6f92627f8a39e8066b88b94da677668b.url(options),
    method: 'get',
})

index6f92627f8a39e8066b88b94da677668b.definition = {
    methods: ["get","head"],
    url: '/portal/business-trips',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/portal/business-trips'
*/
index6f92627f8a39e8066b88b94da677668b.url = (options?: RouteQueryOptions) => {
    return index6f92627f8a39e8066b88b94da677668b.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/portal/business-trips'
*/
index6f92627f8a39e8066b88b94da677668b.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index6f92627f8a39e8066b88b94da677668b.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/portal/business-trips'
*/
index6f92627f8a39e8066b88b94da677668b.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index6f92627f8a39e8066b88b94da677668b.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/portal/business-trips'
*/
const index6f92627f8a39e8066b88b94da677668bForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index6f92627f8a39e8066b88b94da677668b.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/portal/business-trips'
*/
index6f92627f8a39e8066b88b94da677668bForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index6f92627f8a39e8066b88b94da677668b.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/portal/business-trips'
*/
index6f92627f8a39e8066b88b94da677668bForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index6f92627f8a39e8066b88b94da677668b.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index6f92627f8a39e8066b88b94da677668b.form = index6f92627f8a39e8066b88b94da677668bForm
/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/hris/business-trips'
*/
const indexa959c842993f8da16099712756d7939b = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexa959c842993f8da16099712756d7939b.url(options),
    method: 'get',
})

indexa959c842993f8da16099712756d7939b.definition = {
    methods: ["get","head"],
    url: '/hris/business-trips',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/hris/business-trips'
*/
indexa959c842993f8da16099712756d7939b.url = (options?: RouteQueryOptions) => {
    return indexa959c842993f8da16099712756d7939b.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/hris/business-trips'
*/
indexa959c842993f8da16099712756d7939b.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexa959c842993f8da16099712756d7939b.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/hris/business-trips'
*/
indexa959c842993f8da16099712756d7939b.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: indexa959c842993f8da16099712756d7939b.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/hris/business-trips'
*/
const indexa959c842993f8da16099712756d7939bForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexa959c842993f8da16099712756d7939b.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/hris/business-trips'
*/
indexa959c842993f8da16099712756d7939bForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexa959c842993f8da16099712756d7939b.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::index
* @see app/Http/Controllers/Hris/BusinessTripController.php:46
* @route '/hris/business-trips'
*/
indexa959c842993f8da16099712756d7939bForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexa959c842993f8da16099712756d7939b.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

indexa959c842993f8da16099712756d7939b.form = indexa959c842993f8da16099712756d7939bForm

export const index = {
    '/portal/business-trips': index6f92627f8a39e8066b88b94da677668b,
    '/hris/business-trips': indexa959c842993f8da16099712756d7939b,
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::store
* @see app/Http/Controllers/Hris/BusinessTripController.php:65
* @route '/portal/business-trips'
*/
const store6f92627f8a39e8066b88b94da677668b = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store6f92627f8a39e8066b88b94da677668b.url(options),
    method: 'post',
})

store6f92627f8a39e8066b88b94da677668b.definition = {
    methods: ["post"],
    url: '/portal/business-trips',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::store
* @see app/Http/Controllers/Hris/BusinessTripController.php:65
* @route '/portal/business-trips'
*/
store6f92627f8a39e8066b88b94da677668b.url = (options?: RouteQueryOptions) => {
    return store6f92627f8a39e8066b88b94da677668b.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::store
* @see app/Http/Controllers/Hris/BusinessTripController.php:65
* @route '/portal/business-trips'
*/
store6f92627f8a39e8066b88b94da677668b.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store6f92627f8a39e8066b88b94da677668b.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::store
* @see app/Http/Controllers/Hris/BusinessTripController.php:65
* @route '/portal/business-trips'
*/
const store6f92627f8a39e8066b88b94da677668bForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store6f92627f8a39e8066b88b94da677668b.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::store
* @see app/Http/Controllers/Hris/BusinessTripController.php:65
* @route '/portal/business-trips'
*/
store6f92627f8a39e8066b88b94da677668bForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store6f92627f8a39e8066b88b94da677668b.url(options),
    method: 'post',
})

store6f92627f8a39e8066b88b94da677668b.form = store6f92627f8a39e8066b88b94da677668bForm
/**
* @see \App\Http\Controllers\Hris\BusinessTripController::store
* @see app/Http/Controllers/Hris/BusinessTripController.php:65
* @route '/hris/business-trips'
*/
const storea959c842993f8da16099712756d7939b = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storea959c842993f8da16099712756d7939b.url(options),
    method: 'post',
})

storea959c842993f8da16099712756d7939b.definition = {
    methods: ["post"],
    url: '/hris/business-trips',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::store
* @see app/Http/Controllers/Hris/BusinessTripController.php:65
* @route '/hris/business-trips'
*/
storea959c842993f8da16099712756d7939b.url = (options?: RouteQueryOptions) => {
    return storea959c842993f8da16099712756d7939b.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::store
* @see app/Http/Controllers/Hris/BusinessTripController.php:65
* @route '/hris/business-trips'
*/
storea959c842993f8da16099712756d7939b.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storea959c842993f8da16099712756d7939b.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::store
* @see app/Http/Controllers/Hris/BusinessTripController.php:65
* @route '/hris/business-trips'
*/
const storea959c842993f8da16099712756d7939bForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storea959c842993f8da16099712756d7939b.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::store
* @see app/Http/Controllers/Hris/BusinessTripController.php:65
* @route '/hris/business-trips'
*/
storea959c842993f8da16099712756d7939bForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storea959c842993f8da16099712756d7939b.url(options),
    method: 'post',
})

storea959c842993f8da16099712756d7939b.form = storea959c842993f8da16099712756d7939bForm

export const store = {
    '/portal/business-trips': store6f92627f8a39e8066b88b94da677668b,
    '/hris/business-trips': storea959c842993f8da16099712756d7939b,
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::settle
* @see app/Http/Controllers/Hris/BusinessTripController.php:100
* @route '/portal/business-trips/{trip}/settlement'
*/
const settlede3878eb822d5ce48bf31bf62b1cdce6 = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: settlede3878eb822d5ce48bf31bf62b1cdce6.url(args, options),
    method: 'post',
})

settlede3878eb822d5ce48bf31bf62b1cdce6.definition = {
    methods: ["post"],
    url: '/portal/business-trips/{trip}/settlement',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::settle
* @see app/Http/Controllers/Hris/BusinessTripController.php:100
* @route '/portal/business-trips/{trip}/settlement'
*/
settlede3878eb822d5ce48bf31bf62b1cdce6.url = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return settlede3878eb822d5ce48bf31bf62b1cdce6.definition.url
            .replace('{trip}', parsedArgs.trip.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::settle
* @see app/Http/Controllers/Hris/BusinessTripController.php:100
* @route '/portal/business-trips/{trip}/settlement'
*/
settlede3878eb822d5ce48bf31bf62b1cdce6.post = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: settlede3878eb822d5ce48bf31bf62b1cdce6.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::settle
* @see app/Http/Controllers/Hris/BusinessTripController.php:100
* @route '/portal/business-trips/{trip}/settlement'
*/
const settlede3878eb822d5ce48bf31bf62b1cdce6Form = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: settlede3878eb822d5ce48bf31bf62b1cdce6.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::settle
* @see app/Http/Controllers/Hris/BusinessTripController.php:100
* @route '/portal/business-trips/{trip}/settlement'
*/
settlede3878eb822d5ce48bf31bf62b1cdce6Form.post = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: settlede3878eb822d5ce48bf31bf62b1cdce6.url(args, options),
    method: 'post',
})

settlede3878eb822d5ce48bf31bf62b1cdce6.form = settlede3878eb822d5ce48bf31bf62b1cdce6Form
/**
* @see \App\Http\Controllers\Hris\BusinessTripController::settle
* @see app/Http/Controllers/Hris/BusinessTripController.php:100
* @route '/hris/business-trips/{trip}/settlement'
*/
const settle00a96802d43b95561fe3e7f4ce4e8d40 = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: settle00a96802d43b95561fe3e7f4ce4e8d40.url(args, options),
    method: 'post',
})

settle00a96802d43b95561fe3e7f4ce4e8d40.definition = {
    methods: ["post"],
    url: '/hris/business-trips/{trip}/settlement',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::settle
* @see app/Http/Controllers/Hris/BusinessTripController.php:100
* @route '/hris/business-trips/{trip}/settlement'
*/
settle00a96802d43b95561fe3e7f4ce4e8d40.url = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return settle00a96802d43b95561fe3e7f4ce4e8d40.definition.url
            .replace('{trip}', parsedArgs.trip.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::settle
* @see app/Http/Controllers/Hris/BusinessTripController.php:100
* @route '/hris/business-trips/{trip}/settlement'
*/
settle00a96802d43b95561fe3e7f4ce4e8d40.post = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: settle00a96802d43b95561fe3e7f4ce4e8d40.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::settle
* @see app/Http/Controllers/Hris/BusinessTripController.php:100
* @route '/hris/business-trips/{trip}/settlement'
*/
const settle00a96802d43b95561fe3e7f4ce4e8d40Form = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: settle00a96802d43b95561fe3e7f4ce4e8d40.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::settle
* @see app/Http/Controllers/Hris/BusinessTripController.php:100
* @route '/hris/business-trips/{trip}/settlement'
*/
settle00a96802d43b95561fe3e7f4ce4e8d40Form.post = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: settle00a96802d43b95561fe3e7f4ce4e8d40.url(args, options),
    method: 'post',
})

settle00a96802d43b95561fe3e7f4ce4e8d40.form = settle00a96802d43b95561fe3e7f4ce4e8d40Form

export const settle = {
    '/portal/business-trips/{trip}/settlement': settlede3878eb822d5ce48bf31bf62b1cdce6,
    '/hris/business-trips/{trip}/settlement': settle00a96802d43b95561fe3e7f4ce4e8d40,
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/portal/business-trips/{trip}/letter'
*/
const letter529f0aaa81507163b2fd10b1ecda7d9f = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: letter529f0aaa81507163b2fd10b1ecda7d9f.url(args, options),
    method: 'get',
})

letter529f0aaa81507163b2fd10b1ecda7d9f.definition = {
    methods: ["get","head"],
    url: '/portal/business-trips/{trip}/letter',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/portal/business-trips/{trip}/letter'
*/
letter529f0aaa81507163b2fd10b1ecda7d9f.url = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return letter529f0aaa81507163b2fd10b1ecda7d9f.definition.url
            .replace('{trip}', parsedArgs.trip.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/portal/business-trips/{trip}/letter'
*/
letter529f0aaa81507163b2fd10b1ecda7d9f.get = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: letter529f0aaa81507163b2fd10b1ecda7d9f.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/portal/business-trips/{trip}/letter'
*/
letter529f0aaa81507163b2fd10b1ecda7d9f.head = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: letter529f0aaa81507163b2fd10b1ecda7d9f.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/portal/business-trips/{trip}/letter'
*/
const letter529f0aaa81507163b2fd10b1ecda7d9fForm = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: letter529f0aaa81507163b2fd10b1ecda7d9f.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/portal/business-trips/{trip}/letter'
*/
letter529f0aaa81507163b2fd10b1ecda7d9fForm.get = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: letter529f0aaa81507163b2fd10b1ecda7d9f.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/portal/business-trips/{trip}/letter'
*/
letter529f0aaa81507163b2fd10b1ecda7d9fForm.head = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: letter529f0aaa81507163b2fd10b1ecda7d9f.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

letter529f0aaa81507163b2fd10b1ecda7d9f.form = letter529f0aaa81507163b2fd10b1ecda7d9fForm
/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/hris/business-trips/{trip}/letter'
*/
const lettercaae8d1b26531b5084af163d43edafe5 = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: lettercaae8d1b26531b5084af163d43edafe5.url(args, options),
    method: 'get',
})

lettercaae8d1b26531b5084af163d43edafe5.definition = {
    methods: ["get","head"],
    url: '/hris/business-trips/{trip}/letter',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/hris/business-trips/{trip}/letter'
*/
lettercaae8d1b26531b5084af163d43edafe5.url = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return lettercaae8d1b26531b5084af163d43edafe5.definition.url
            .replace('{trip}', parsedArgs.trip.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/hris/business-trips/{trip}/letter'
*/
lettercaae8d1b26531b5084af163d43edafe5.get = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: lettercaae8d1b26531b5084af163d43edafe5.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/hris/business-trips/{trip}/letter'
*/
lettercaae8d1b26531b5084af163d43edafe5.head = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: lettercaae8d1b26531b5084af163d43edafe5.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/hris/business-trips/{trip}/letter'
*/
const lettercaae8d1b26531b5084af163d43edafe5Form = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: lettercaae8d1b26531b5084af163d43edafe5.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/hris/business-trips/{trip}/letter'
*/
lettercaae8d1b26531b5084af163d43edafe5Form.get = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: lettercaae8d1b26531b5084af163d43edafe5.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::letter
* @see app/Http/Controllers/Hris/BusinessTripController.php:134
* @route '/hris/business-trips/{trip}/letter'
*/
lettercaae8d1b26531b5084af163d43edafe5Form.head = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: lettercaae8d1b26531b5084af163d43edafe5.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

lettercaae8d1b26531b5084af163d43edafe5.form = lettercaae8d1b26531b5084af163d43edafe5Form

export const letter = {
    '/portal/business-trips/{trip}/letter': letter529f0aaa81507163b2fd10b1ecda7d9f,
    '/hris/business-trips/{trip}/letter': lettercaae8d1b26531b5084af163d43edafe5,
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/portal/business-trips/{trip}/receipts/{line}/{file}'
*/
const receipta93f098980597491a215762b3af64f08 = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: receipta93f098980597491a215762b3af64f08.url(args, options),
    method: 'get',
})

receipta93f098980597491a215762b3af64f08.definition = {
    methods: ["get","head"],
    url: '/portal/business-trips/{trip}/receipts/{line}/{file}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/portal/business-trips/{trip}/receipts/{line}/{file}'
*/
receipta93f098980597491a215762b3af64f08.url = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions) => {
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

    return receipta93f098980597491a215762b3af64f08.definition.url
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
receipta93f098980597491a215762b3af64f08.get = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: receipta93f098980597491a215762b3af64f08.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/portal/business-trips/{trip}/receipts/{line}/{file}'
*/
receipta93f098980597491a215762b3af64f08.head = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: receipta93f098980597491a215762b3af64f08.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/portal/business-trips/{trip}/receipts/{line}/{file}'
*/
const receipta93f098980597491a215762b3af64f08Form = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: receipta93f098980597491a215762b3af64f08.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/portal/business-trips/{trip}/receipts/{line}/{file}'
*/
receipta93f098980597491a215762b3af64f08Form.get = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: receipta93f098980597491a215762b3af64f08.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/portal/business-trips/{trip}/receipts/{line}/{file}'
*/
receipta93f098980597491a215762b3af64f08Form.head = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: receipta93f098980597491a215762b3af64f08.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

receipta93f098980597491a215762b3af64f08.form = receipta93f098980597491a215762b3af64f08Form
/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/hris/business-trips/{trip}/receipts/{line}/{file}'
*/
const receipt82b8b60ae7267a621dae15ddd63d4a5f = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: receipt82b8b60ae7267a621dae15ddd63d4a5f.url(args, options),
    method: 'get',
})

receipt82b8b60ae7267a621dae15ddd63d4a5f.definition = {
    methods: ["get","head"],
    url: '/hris/business-trips/{trip}/receipts/{line}/{file}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/hris/business-trips/{trip}/receipts/{line}/{file}'
*/
receipt82b8b60ae7267a621dae15ddd63d4a5f.url = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions) => {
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

    return receipt82b8b60ae7267a621dae15ddd63d4a5f.definition.url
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
receipt82b8b60ae7267a621dae15ddd63d4a5f.get = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: receipt82b8b60ae7267a621dae15ddd63d4a5f.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/hris/business-trips/{trip}/receipts/{line}/{file}'
*/
receipt82b8b60ae7267a621dae15ddd63d4a5f.head = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: receipt82b8b60ae7267a621dae15ddd63d4a5f.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/hris/business-trips/{trip}/receipts/{line}/{file}'
*/
const receipt82b8b60ae7267a621dae15ddd63d4a5fForm = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: receipt82b8b60ae7267a621dae15ddd63d4a5f.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/hris/business-trips/{trip}/receipts/{line}/{file}'
*/
receipt82b8b60ae7267a621dae15ddd63d4a5fForm.get = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: receipt82b8b60ae7267a621dae15ddd63d4a5f.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::receipt
* @see app/Http/Controllers/Hris/BusinessTripController.php:144
* @route '/hris/business-trips/{trip}/receipts/{line}/{file}'
*/
receipt82b8b60ae7267a621dae15ddd63d4a5fForm.head = (args: { trip: number | { id: number }, line: string | number, file: string | number } | [trip: number | { id: number }, line: string | number, file: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: receipt82b8b60ae7267a621dae15ddd63d4a5f.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

receipt82b8b60ae7267a621dae15ddd63d4a5f.form = receipt82b8b60ae7267a621dae15ddd63d4a5fForm

export const receipt = {
    '/portal/business-trips/{trip}/receipts/{line}/{file}': receipta93f098980597491a215762b3af64f08,
    '/hris/business-trips/{trip}/receipts/{line}/{file}': receipt82b8b60ae7267a621dae15ddd63d4a5f,
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::decide
* @see app/Http/Controllers/Hris/BusinessTripController.php:81
* @route '/hris/business-trips/{trip}/decision'
*/
export const decide = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: decide.url(args, options),
    method: 'post',
})

decide.definition = {
    methods: ["post"],
    url: '/hris/business-trips/{trip}/decision',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::decide
* @see app/Http/Controllers/Hris/BusinessTripController.php:81
* @route '/hris/business-trips/{trip}/decision'
*/
decide.url = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return decide.definition.url
            .replace('{trip}', parsedArgs.trip.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::decide
* @see app/Http/Controllers/Hris/BusinessTripController.php:81
* @route '/hris/business-trips/{trip}/decision'
*/
decide.post = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: decide.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::decide
* @see app/Http/Controllers/Hris/BusinessTripController.php:81
* @route '/hris/business-trips/{trip}/decision'
*/
const decideForm = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: decide.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\BusinessTripController::decide
* @see app/Http/Controllers/Hris/BusinessTripController.php:81
* @route '/hris/business-trips/{trip}/decision'
*/
decideForm.post = (args: { trip: number | { id: number } } | [trip: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: decide.url(args, options),
    method: 'post',
})

decide.form = decideForm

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

const BusinessTripController = { index, store, settle, letter, receipt, decide, advance, review, close }

export default BusinessTripController