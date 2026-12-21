import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\PortalResourceController::index
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/api/mobile/v1/portal/reprimands'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/reprimands',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalResourceController::index
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/api/mobile/v1/portal/reprimands'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalResourceController::index
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/api/mobile/v1/portal/reprimands'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::index
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/api/mobile/v1/portal/reprimands'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::index
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/api/mobile/v1/portal/reprimands'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::index
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/api/mobile/v1/portal/reprimands'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::index
* @see app/Http/Controllers/Api/PortalResourceController.php:211
* @route '/api/mobile/v1/portal/reprimands'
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
* @see \App\Http\Controllers\Api\PortalResourceController::letterDownload
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/api/mobile/v1/portal/reprimands/{reprimand}/letter-download'
*/
export const letterDownload = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: letterDownload.url(args, options),
    method: 'get',
})

letterDownload.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/reprimands/{reprimand}/letter-download',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalResourceController::letterDownload
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/api/mobile/v1/portal/reprimands/{reprimand}/letter-download'
*/
letterDownload.url = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { reprimand: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { reprimand: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            reprimand: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        reprimand: typeof args.reprimand === 'object'
        ? args.reprimand.id
        : args.reprimand,
    }

    return letterDownload.definition.url
            .replace('{reprimand}', parsedArgs.reprimand.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalResourceController::letterDownload
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/api/mobile/v1/portal/reprimands/{reprimand}/letter-download'
*/
letterDownload.get = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: letterDownload.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::letterDownload
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/api/mobile/v1/portal/reprimands/{reprimand}/letter-download'
*/
letterDownload.head = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: letterDownload.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::letterDownload
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/api/mobile/v1/portal/reprimands/{reprimand}/letter-download'
*/
const letterDownloadForm = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: letterDownload.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::letterDownload
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/api/mobile/v1/portal/reprimands/{reprimand}/letter-download'
*/
letterDownloadForm.get = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: letterDownload.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::letterDownload
* @see app/Http/Controllers/Api/PortalResourceController.php:245
* @route '/api/mobile/v1/portal/reprimands/{reprimand}/letter-download'
*/
letterDownloadForm.head = (args: { reprimand: number | { id: number } } | [reprimand: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: letterDownload.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

letterDownload.form = letterDownloadForm

const reprimands = {
    index: Object.assign(index, index),
    letterDownload: Object.assign(letterDownload, letterDownload),
}

export default reprimands