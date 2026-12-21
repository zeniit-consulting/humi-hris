import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportMethod
* @see app/Http/Controllers/Hris/TaxBpjsController.php:73
* @route '/hris/tax-bpjs/ebupot/export'
*/
export const exportMethod = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportMethod.url(options),
    method: 'get',
})

exportMethod.definition = {
    methods: ["get","head"],
    url: '/hris/tax-bpjs/ebupot/export',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportMethod
* @see app/Http/Controllers/Hris/TaxBpjsController.php:73
* @route '/hris/tax-bpjs/ebupot/export'
*/
exportMethod.url = (options?: RouteQueryOptions) => {
    return exportMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportMethod
* @see app/Http/Controllers/Hris/TaxBpjsController.php:73
* @route '/hris/tax-bpjs/ebupot/export'
*/
exportMethod.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportMethod
* @see app/Http/Controllers/Hris/TaxBpjsController.php:73
* @route '/hris/tax-bpjs/ebupot/export'
*/
exportMethod.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: exportMethod.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportMethod
* @see app/Http/Controllers/Hris/TaxBpjsController.php:73
* @route '/hris/tax-bpjs/ebupot/export'
*/
const exportMethodForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportMethod
* @see app/Http/Controllers/Hris/TaxBpjsController.php:73
* @route '/hris/tax-bpjs/ebupot/export'
*/
exportMethodForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportMethod
* @see app/Http/Controllers/Hris/TaxBpjsController.php:73
* @route '/hris/tax-bpjs/ebupot/export'
*/
exportMethodForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethod.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

exportMethod.form = exportMethodForm

const ebupot = {
    export: Object.assign(exportMethod, exportMethod),
}

export default ebupot