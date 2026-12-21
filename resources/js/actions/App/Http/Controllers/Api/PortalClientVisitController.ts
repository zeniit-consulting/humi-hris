import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::index
* @see app/Http/Controllers/Api/PortalClientVisitController.php:18
* @route '/api/mobile/v1/portal/client-visits'
*/
const index7f9d3d66cbbe6aea9137a77e58685c14 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index7f9d3d66cbbe6aea9137a77e58685c14.url(options),
    method: 'get',
})

index7f9d3d66cbbe6aea9137a77e58685c14.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/client-visits',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::index
* @see app/Http/Controllers/Api/PortalClientVisitController.php:18
* @route '/api/mobile/v1/portal/client-visits'
*/
index7f9d3d66cbbe6aea9137a77e58685c14.url = (options?: RouteQueryOptions) => {
    return index7f9d3d66cbbe6aea9137a77e58685c14.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::index
* @see app/Http/Controllers/Api/PortalClientVisitController.php:18
* @route '/api/mobile/v1/portal/client-visits'
*/
index7f9d3d66cbbe6aea9137a77e58685c14.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index7f9d3d66cbbe6aea9137a77e58685c14.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::index
* @see app/Http/Controllers/Api/PortalClientVisitController.php:18
* @route '/api/mobile/v1/portal/client-visits'
*/
index7f9d3d66cbbe6aea9137a77e58685c14.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index7f9d3d66cbbe6aea9137a77e58685c14.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::index
* @see app/Http/Controllers/Api/PortalClientVisitController.php:18
* @route '/api/mobile/v1/portal/client-visits'
*/
const index7f9d3d66cbbe6aea9137a77e58685c14Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index7f9d3d66cbbe6aea9137a77e58685c14.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::index
* @see app/Http/Controllers/Api/PortalClientVisitController.php:18
* @route '/api/mobile/v1/portal/client-visits'
*/
index7f9d3d66cbbe6aea9137a77e58685c14Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index7f9d3d66cbbe6aea9137a77e58685c14.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::index
* @see app/Http/Controllers/Api/PortalClientVisitController.php:18
* @route '/api/mobile/v1/portal/client-visits'
*/
index7f9d3d66cbbe6aea9137a77e58685c14Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index7f9d3d66cbbe6aea9137a77e58685c14.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index7f9d3d66cbbe6aea9137a77e58685c14.form = index7f9d3d66cbbe6aea9137a77e58685c14Form
/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::index
* @see app/Http/Controllers/Api/PortalClientVisitController.php:18
* @route '/portal/api/client-visits'
*/
const index3fe8ae26cc22a4a2fe920a5dcd7906f3 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index3fe8ae26cc22a4a2fe920a5dcd7906f3.url(options),
    method: 'get',
})

index3fe8ae26cc22a4a2fe920a5dcd7906f3.definition = {
    methods: ["get","head"],
    url: '/portal/api/client-visits',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::index
* @see app/Http/Controllers/Api/PortalClientVisitController.php:18
* @route '/portal/api/client-visits'
*/
index3fe8ae26cc22a4a2fe920a5dcd7906f3.url = (options?: RouteQueryOptions) => {
    return index3fe8ae26cc22a4a2fe920a5dcd7906f3.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::index
* @see app/Http/Controllers/Api/PortalClientVisitController.php:18
* @route '/portal/api/client-visits'
*/
index3fe8ae26cc22a4a2fe920a5dcd7906f3.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index3fe8ae26cc22a4a2fe920a5dcd7906f3.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::index
* @see app/Http/Controllers/Api/PortalClientVisitController.php:18
* @route '/portal/api/client-visits'
*/
index3fe8ae26cc22a4a2fe920a5dcd7906f3.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index3fe8ae26cc22a4a2fe920a5dcd7906f3.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::index
* @see app/Http/Controllers/Api/PortalClientVisitController.php:18
* @route '/portal/api/client-visits'
*/
const index3fe8ae26cc22a4a2fe920a5dcd7906f3Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index3fe8ae26cc22a4a2fe920a5dcd7906f3.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::index
* @see app/Http/Controllers/Api/PortalClientVisitController.php:18
* @route '/portal/api/client-visits'
*/
index3fe8ae26cc22a4a2fe920a5dcd7906f3Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index3fe8ae26cc22a4a2fe920a5dcd7906f3.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::index
* @see app/Http/Controllers/Api/PortalClientVisitController.php:18
* @route '/portal/api/client-visits'
*/
index3fe8ae26cc22a4a2fe920a5dcd7906f3Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index3fe8ae26cc22a4a2fe920a5dcd7906f3.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index3fe8ae26cc22a4a2fe920a5dcd7906f3.form = index3fe8ae26cc22a4a2fe920a5dcd7906f3Form

export const index = {
    '/api/mobile/v1/portal/client-visits': index7f9d3d66cbbe6aea9137a77e58685c14,
    '/portal/api/client-visits': index3fe8ae26cc22a4a2fe920a5dcd7906f3,
}

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::store
* @see app/Http/Controllers/Api/PortalClientVisitController.php:43
* @route '/api/mobile/v1/portal/client-visits'
*/
const store7f9d3d66cbbe6aea9137a77e58685c14 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store7f9d3d66cbbe6aea9137a77e58685c14.url(options),
    method: 'post',
})

store7f9d3d66cbbe6aea9137a77e58685c14.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/portal/client-visits',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::store
* @see app/Http/Controllers/Api/PortalClientVisitController.php:43
* @route '/api/mobile/v1/portal/client-visits'
*/
store7f9d3d66cbbe6aea9137a77e58685c14.url = (options?: RouteQueryOptions) => {
    return store7f9d3d66cbbe6aea9137a77e58685c14.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::store
* @see app/Http/Controllers/Api/PortalClientVisitController.php:43
* @route '/api/mobile/v1/portal/client-visits'
*/
store7f9d3d66cbbe6aea9137a77e58685c14.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store7f9d3d66cbbe6aea9137a77e58685c14.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::store
* @see app/Http/Controllers/Api/PortalClientVisitController.php:43
* @route '/api/mobile/v1/portal/client-visits'
*/
const store7f9d3d66cbbe6aea9137a77e58685c14Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store7f9d3d66cbbe6aea9137a77e58685c14.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::store
* @see app/Http/Controllers/Api/PortalClientVisitController.php:43
* @route '/api/mobile/v1/portal/client-visits'
*/
store7f9d3d66cbbe6aea9137a77e58685c14Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store7f9d3d66cbbe6aea9137a77e58685c14.url(options),
    method: 'post',
})

store7f9d3d66cbbe6aea9137a77e58685c14.form = store7f9d3d66cbbe6aea9137a77e58685c14Form
/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::store
* @see app/Http/Controllers/Api/PortalClientVisitController.php:43
* @route '/portal/api/client-visits'
*/
const store3fe8ae26cc22a4a2fe920a5dcd7906f3 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store3fe8ae26cc22a4a2fe920a5dcd7906f3.url(options),
    method: 'post',
})

store3fe8ae26cc22a4a2fe920a5dcd7906f3.definition = {
    methods: ["post"],
    url: '/portal/api/client-visits',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::store
* @see app/Http/Controllers/Api/PortalClientVisitController.php:43
* @route '/portal/api/client-visits'
*/
store3fe8ae26cc22a4a2fe920a5dcd7906f3.url = (options?: RouteQueryOptions) => {
    return store3fe8ae26cc22a4a2fe920a5dcd7906f3.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::store
* @see app/Http/Controllers/Api/PortalClientVisitController.php:43
* @route '/portal/api/client-visits'
*/
store3fe8ae26cc22a4a2fe920a5dcd7906f3.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store3fe8ae26cc22a4a2fe920a5dcd7906f3.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::store
* @see app/Http/Controllers/Api/PortalClientVisitController.php:43
* @route '/portal/api/client-visits'
*/
const store3fe8ae26cc22a4a2fe920a5dcd7906f3Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store3fe8ae26cc22a4a2fe920a5dcd7906f3.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::store
* @see app/Http/Controllers/Api/PortalClientVisitController.php:43
* @route '/portal/api/client-visits'
*/
store3fe8ae26cc22a4a2fe920a5dcd7906f3Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store3fe8ae26cc22a4a2fe920a5dcd7906f3.url(options),
    method: 'post',
})

store3fe8ae26cc22a4a2fe920a5dcd7906f3.form = store3fe8ae26cc22a4a2fe920a5dcd7906f3Form

export const store = {
    '/api/mobile/v1/portal/client-visits': store7f9d3d66cbbe6aea9137a77e58685c14,
    '/portal/api/client-visits': store3fe8ae26cc22a4a2fe920a5dcd7906f3,
}

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::clockOut
* @see app/Http/Controllers/Api/PortalClientVisitController.php:77
* @route '/api/mobile/v1/portal/client-visits/{visit}/clock-out'
*/
const clockOut1557f7c3c641f019690122b2ac13b49b = (args: { visit: number | { id: number } } | [visit: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: clockOut1557f7c3c641f019690122b2ac13b49b.url(args, options),
    method: 'put',
})

clockOut1557f7c3c641f019690122b2ac13b49b.definition = {
    methods: ["put"],
    url: '/api/mobile/v1/portal/client-visits/{visit}/clock-out',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::clockOut
* @see app/Http/Controllers/Api/PortalClientVisitController.php:77
* @route '/api/mobile/v1/portal/client-visits/{visit}/clock-out'
*/
clockOut1557f7c3c641f019690122b2ac13b49b.url = (args: { visit: number | { id: number } } | [visit: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { visit: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { visit: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            visit: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        visit: typeof args.visit === 'object'
        ? args.visit.id
        : args.visit,
    }

    return clockOut1557f7c3c641f019690122b2ac13b49b.definition.url
            .replace('{visit}', parsedArgs.visit.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::clockOut
* @see app/Http/Controllers/Api/PortalClientVisitController.php:77
* @route '/api/mobile/v1/portal/client-visits/{visit}/clock-out'
*/
clockOut1557f7c3c641f019690122b2ac13b49b.put = (args: { visit: number | { id: number } } | [visit: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: clockOut1557f7c3c641f019690122b2ac13b49b.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::clockOut
* @see app/Http/Controllers/Api/PortalClientVisitController.php:77
* @route '/api/mobile/v1/portal/client-visits/{visit}/clock-out'
*/
const clockOut1557f7c3c641f019690122b2ac13b49bForm = (args: { visit: number | { id: number } } | [visit: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: clockOut1557f7c3c641f019690122b2ac13b49b.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::clockOut
* @see app/Http/Controllers/Api/PortalClientVisitController.php:77
* @route '/api/mobile/v1/portal/client-visits/{visit}/clock-out'
*/
clockOut1557f7c3c641f019690122b2ac13b49bForm.put = (args: { visit: number | { id: number } } | [visit: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: clockOut1557f7c3c641f019690122b2ac13b49b.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

clockOut1557f7c3c641f019690122b2ac13b49b.form = clockOut1557f7c3c641f019690122b2ac13b49bForm
/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::clockOut
* @see app/Http/Controllers/Api/PortalClientVisitController.php:77
* @route '/portal/api/client-visits/{visit}/clock-out'
*/
const clockOut87ec333ef53e0802ec796ddf54e741d1 = (args: { visit: number | { id: number } } | [visit: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: clockOut87ec333ef53e0802ec796ddf54e741d1.url(args, options),
    method: 'put',
})

clockOut87ec333ef53e0802ec796ddf54e741d1.definition = {
    methods: ["put"],
    url: '/portal/api/client-visits/{visit}/clock-out',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::clockOut
* @see app/Http/Controllers/Api/PortalClientVisitController.php:77
* @route '/portal/api/client-visits/{visit}/clock-out'
*/
clockOut87ec333ef53e0802ec796ddf54e741d1.url = (args: { visit: number | { id: number } } | [visit: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { visit: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { visit: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            visit: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        visit: typeof args.visit === 'object'
        ? args.visit.id
        : args.visit,
    }

    return clockOut87ec333ef53e0802ec796ddf54e741d1.definition.url
            .replace('{visit}', parsedArgs.visit.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::clockOut
* @see app/Http/Controllers/Api/PortalClientVisitController.php:77
* @route '/portal/api/client-visits/{visit}/clock-out'
*/
clockOut87ec333ef53e0802ec796ddf54e741d1.put = (args: { visit: number | { id: number } } | [visit: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: clockOut87ec333ef53e0802ec796ddf54e741d1.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::clockOut
* @see app/Http/Controllers/Api/PortalClientVisitController.php:77
* @route '/portal/api/client-visits/{visit}/clock-out'
*/
const clockOut87ec333ef53e0802ec796ddf54e741d1Form = (args: { visit: number | { id: number } } | [visit: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: clockOut87ec333ef53e0802ec796ddf54e741d1.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalClientVisitController::clockOut
* @see app/Http/Controllers/Api/PortalClientVisitController.php:77
* @route '/portal/api/client-visits/{visit}/clock-out'
*/
clockOut87ec333ef53e0802ec796ddf54e741d1Form.put = (args: { visit: number | { id: number } } | [visit: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: clockOut87ec333ef53e0802ec796ddf54e741d1.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

clockOut87ec333ef53e0802ec796ddf54e741d1.form = clockOut87ec333ef53e0802ec796ddf54e741d1Form

export const clockOut = {
    '/api/mobile/v1/portal/client-visits/{visit}/clock-out': clockOut1557f7c3c641f019690122b2ac13b49b,
    '/portal/api/client-visits/{visit}/clock-out': clockOut87ec333ef53e0802ec796ddf54e741d1,
}

const PortalClientVisitController = { index, store, clockOut }

export default PortalClientVisitController