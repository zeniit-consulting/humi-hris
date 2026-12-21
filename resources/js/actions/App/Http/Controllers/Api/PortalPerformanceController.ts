import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::index
* @see app/Http/Controllers/Api/PortalPerformanceController.php:26
* @route '/api/mobile/v1/portal/performances'
*/
const index3ca52cf72268a662b3f2bdd56f1295ab = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index3ca52cf72268a662b3f2bdd56f1295ab.url(options),
    method: 'get',
})

index3ca52cf72268a662b3f2bdd56f1295ab.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/performances',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::index
* @see app/Http/Controllers/Api/PortalPerformanceController.php:26
* @route '/api/mobile/v1/portal/performances'
*/
index3ca52cf72268a662b3f2bdd56f1295ab.url = (options?: RouteQueryOptions) => {
    return index3ca52cf72268a662b3f2bdd56f1295ab.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::index
* @see app/Http/Controllers/Api/PortalPerformanceController.php:26
* @route '/api/mobile/v1/portal/performances'
*/
index3ca52cf72268a662b3f2bdd56f1295ab.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index3ca52cf72268a662b3f2bdd56f1295ab.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::index
* @see app/Http/Controllers/Api/PortalPerformanceController.php:26
* @route '/api/mobile/v1/portal/performances'
*/
index3ca52cf72268a662b3f2bdd56f1295ab.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index3ca52cf72268a662b3f2bdd56f1295ab.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::index
* @see app/Http/Controllers/Api/PortalPerformanceController.php:26
* @route '/api/mobile/v1/portal/performances'
*/
const index3ca52cf72268a662b3f2bdd56f1295abForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index3ca52cf72268a662b3f2bdd56f1295ab.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::index
* @see app/Http/Controllers/Api/PortalPerformanceController.php:26
* @route '/api/mobile/v1/portal/performances'
*/
index3ca52cf72268a662b3f2bdd56f1295abForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index3ca52cf72268a662b3f2bdd56f1295ab.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::index
* @see app/Http/Controllers/Api/PortalPerformanceController.php:26
* @route '/api/mobile/v1/portal/performances'
*/
index3ca52cf72268a662b3f2bdd56f1295abForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index3ca52cf72268a662b3f2bdd56f1295ab.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index3ca52cf72268a662b3f2bdd56f1295ab.form = index3ca52cf72268a662b3f2bdd56f1295abForm
/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::index
* @see app/Http/Controllers/Api/PortalPerformanceController.php:26
* @route '/portal/api/performances'
*/
const indexb8b0acc6172a2bbfe9ca25b7c9e21f42 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexb8b0acc6172a2bbfe9ca25b7c9e21f42.url(options),
    method: 'get',
})

indexb8b0acc6172a2bbfe9ca25b7c9e21f42.definition = {
    methods: ["get","head"],
    url: '/portal/api/performances',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::index
* @see app/Http/Controllers/Api/PortalPerformanceController.php:26
* @route '/portal/api/performances'
*/
indexb8b0acc6172a2bbfe9ca25b7c9e21f42.url = (options?: RouteQueryOptions) => {
    return indexb8b0acc6172a2bbfe9ca25b7c9e21f42.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::index
* @see app/Http/Controllers/Api/PortalPerformanceController.php:26
* @route '/portal/api/performances'
*/
indexb8b0acc6172a2bbfe9ca25b7c9e21f42.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexb8b0acc6172a2bbfe9ca25b7c9e21f42.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::index
* @see app/Http/Controllers/Api/PortalPerformanceController.php:26
* @route '/portal/api/performances'
*/
indexb8b0acc6172a2bbfe9ca25b7c9e21f42.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: indexb8b0acc6172a2bbfe9ca25b7c9e21f42.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::index
* @see app/Http/Controllers/Api/PortalPerformanceController.php:26
* @route '/portal/api/performances'
*/
const indexb8b0acc6172a2bbfe9ca25b7c9e21f42Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexb8b0acc6172a2bbfe9ca25b7c9e21f42.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::index
* @see app/Http/Controllers/Api/PortalPerformanceController.php:26
* @route '/portal/api/performances'
*/
indexb8b0acc6172a2bbfe9ca25b7c9e21f42Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexb8b0acc6172a2bbfe9ca25b7c9e21f42.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::index
* @see app/Http/Controllers/Api/PortalPerformanceController.php:26
* @route '/portal/api/performances'
*/
indexb8b0acc6172a2bbfe9ca25b7c9e21f42Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexb8b0acc6172a2bbfe9ca25b7c9e21f42.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

indexb8b0acc6172a2bbfe9ca25b7c9e21f42.form = indexb8b0acc6172a2bbfe9ca25b7c9e21f42Form

export const index = {
    '/api/mobile/v1/portal/performances': index3ca52cf72268a662b3f2bdd56f1295ab,
    '/portal/api/performances': indexb8b0acc6172a2bbfe9ca25b7c9e21f42,
}

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::storeCheckIn
* @see app/Http/Controllers/Api/PortalPerformanceController.php:60
* @route '/api/mobile/v1/portal/performances/{review}/check-ins'
*/
const storeCheckIn70575a2d456b3616da218dd71ae07f84 = (args: { review: number | { id: number } } | [review: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeCheckIn70575a2d456b3616da218dd71ae07f84.url(args, options),
    method: 'post',
})

storeCheckIn70575a2d456b3616da218dd71ae07f84.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/portal/performances/{review}/check-ins',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::storeCheckIn
* @see app/Http/Controllers/Api/PortalPerformanceController.php:60
* @route '/api/mobile/v1/portal/performances/{review}/check-ins'
*/
storeCheckIn70575a2d456b3616da218dd71ae07f84.url = (args: { review: number | { id: number } } | [review: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { review: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { review: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            review: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        review: typeof args.review === 'object'
        ? args.review.id
        : args.review,
    }

    return storeCheckIn70575a2d456b3616da218dd71ae07f84.definition.url
            .replace('{review}', parsedArgs.review.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::storeCheckIn
* @see app/Http/Controllers/Api/PortalPerformanceController.php:60
* @route '/api/mobile/v1/portal/performances/{review}/check-ins'
*/
storeCheckIn70575a2d456b3616da218dd71ae07f84.post = (args: { review: number | { id: number } } | [review: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeCheckIn70575a2d456b3616da218dd71ae07f84.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::storeCheckIn
* @see app/Http/Controllers/Api/PortalPerformanceController.php:60
* @route '/api/mobile/v1/portal/performances/{review}/check-ins'
*/
const storeCheckIn70575a2d456b3616da218dd71ae07f84Form = (args: { review: number | { id: number } } | [review: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeCheckIn70575a2d456b3616da218dd71ae07f84.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::storeCheckIn
* @see app/Http/Controllers/Api/PortalPerformanceController.php:60
* @route '/api/mobile/v1/portal/performances/{review}/check-ins'
*/
storeCheckIn70575a2d456b3616da218dd71ae07f84Form.post = (args: { review: number | { id: number } } | [review: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeCheckIn70575a2d456b3616da218dd71ae07f84.url(args, options),
    method: 'post',
})

storeCheckIn70575a2d456b3616da218dd71ae07f84.form = storeCheckIn70575a2d456b3616da218dd71ae07f84Form
/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::storeCheckIn
* @see app/Http/Controllers/Api/PortalPerformanceController.php:60
* @route '/portal/api/performances/{review}/check-ins'
*/
const storeCheckIn20bd52011fc44fb47c868ff160ea467a = (args: { review: number | { id: number } } | [review: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeCheckIn20bd52011fc44fb47c868ff160ea467a.url(args, options),
    method: 'post',
})

storeCheckIn20bd52011fc44fb47c868ff160ea467a.definition = {
    methods: ["post"],
    url: '/portal/api/performances/{review}/check-ins',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::storeCheckIn
* @see app/Http/Controllers/Api/PortalPerformanceController.php:60
* @route '/portal/api/performances/{review}/check-ins'
*/
storeCheckIn20bd52011fc44fb47c868ff160ea467a.url = (args: { review: number | { id: number } } | [review: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { review: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { review: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            review: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        review: typeof args.review === 'object'
        ? args.review.id
        : args.review,
    }

    return storeCheckIn20bd52011fc44fb47c868ff160ea467a.definition.url
            .replace('{review}', parsedArgs.review.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::storeCheckIn
* @see app/Http/Controllers/Api/PortalPerformanceController.php:60
* @route '/portal/api/performances/{review}/check-ins'
*/
storeCheckIn20bd52011fc44fb47c868ff160ea467a.post = (args: { review: number | { id: number } } | [review: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeCheckIn20bd52011fc44fb47c868ff160ea467a.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::storeCheckIn
* @see app/Http/Controllers/Api/PortalPerformanceController.php:60
* @route '/portal/api/performances/{review}/check-ins'
*/
const storeCheckIn20bd52011fc44fb47c868ff160ea467aForm = (args: { review: number | { id: number } } | [review: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeCheckIn20bd52011fc44fb47c868ff160ea467a.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalPerformanceController::storeCheckIn
* @see app/Http/Controllers/Api/PortalPerformanceController.php:60
* @route '/portal/api/performances/{review}/check-ins'
*/
storeCheckIn20bd52011fc44fb47c868ff160ea467aForm.post = (args: { review: number | { id: number } } | [review: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeCheckIn20bd52011fc44fb47c868ff160ea467a.url(args, options),
    method: 'post',
})

storeCheckIn20bd52011fc44fb47c868ff160ea467a.form = storeCheckIn20bd52011fc44fb47c868ff160ea467aForm

export const storeCheckIn = {
    '/api/mobile/v1/portal/performances/{review}/check-ins': storeCheckIn70575a2d456b3616da218dd71ae07f84,
    '/portal/api/performances/{review}/check-ins': storeCheckIn20bd52011fc44fb47c868ff160ea467a,
}

const PortalPerformanceController = { index, storeCheckIn }

export default PortalPerformanceController