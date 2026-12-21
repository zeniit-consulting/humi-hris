import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\Mobile\V1\CompanySavingController::show
* @see app/Http/Controllers/Api/Mobile/V1/CompanySavingController.php:19
* @route '/api/mobile/v1/portal/company-savings'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/company-savings',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\CompanySavingController::show
* @see app/Http/Controllers/Api/Mobile/V1/CompanySavingController.php:19
* @route '/api/mobile/v1/portal/company-savings'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\CompanySavingController::show
* @see app/Http/Controllers/Api/Mobile/V1/CompanySavingController.php:19
* @route '/api/mobile/v1/portal/company-savings'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\CompanySavingController::show
* @see app/Http/Controllers/Api/Mobile/V1/CompanySavingController.php:19
* @route '/api/mobile/v1/portal/company-savings'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\CompanySavingController::show
* @see app/Http/Controllers/Api/Mobile/V1/CompanySavingController.php:19
* @route '/api/mobile/v1/portal/company-savings'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\CompanySavingController::show
* @see app/Http/Controllers/Api/Mobile/V1/CompanySavingController.php:19
* @route '/api/mobile/v1/portal/company-savings'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\CompanySavingController::show
* @see app/Http/Controllers/Api/Mobile/V1/CompanySavingController.php:19
* @route '/api/mobile/v1/portal/company-savings'
*/
showForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

const companySavings = {
    show: Object.assign(show, show),
}

export default companySavings