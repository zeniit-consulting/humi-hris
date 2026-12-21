import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
import responses from './responses'
/**
* @see \App\Http\Controllers\Api\PortalResourceController::index
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/api/mobile/v1/portal/surveys'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/surveys',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalResourceController::index
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/api/mobile/v1/portal/surveys'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalResourceController::index
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/api/mobile/v1/portal/surveys'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::index
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/api/mobile/v1/portal/surveys'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::index
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/api/mobile/v1/portal/surveys'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::index
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/api/mobile/v1/portal/surveys'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalResourceController::index
* @see app/Http/Controllers/Api/PortalResourceController.php:68
* @route '/api/mobile/v1/portal/surveys'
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

const surveys = {
    index: Object.assign(index, index),
    responses: Object.assign(responses, responses),
}

export default surveys