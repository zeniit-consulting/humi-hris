import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportMethod
* @see app/Http/Controllers/Hris/TaxBpjsController.php:155
* @route '/hris/tax-bpjs/bpjs-tk/export'
*/
export const exportMethod = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportMethod.url(options),
    method: 'get',
})

exportMethod.definition = {
    methods: ["get","head"],
    url: '/hris/tax-bpjs/bpjs-tk/export',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportMethod
* @see app/Http/Controllers/Hris/TaxBpjsController.php:155
* @route '/hris/tax-bpjs/bpjs-tk/export'
*/
exportMethod.url = (options?: RouteQueryOptions) => {
    return exportMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportMethod
* @see app/Http/Controllers/Hris/TaxBpjsController.php:155
* @route '/hris/tax-bpjs/bpjs-tk/export'
*/
exportMethod.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportMethod
* @see app/Http/Controllers/Hris/TaxBpjsController.php:155
* @route '/hris/tax-bpjs/bpjs-tk/export'
*/
exportMethod.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: exportMethod.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportMethod
* @see app/Http/Controllers/Hris/TaxBpjsController.php:155
* @route '/hris/tax-bpjs/bpjs-tk/export'
*/
const exportMethodForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportMethod
* @see app/Http/Controllers/Hris/TaxBpjsController.php:155
* @route '/hris/tax-bpjs/bpjs-tk/export'
*/
exportMethodForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportMethod
* @see app/Http/Controllers/Hris/TaxBpjsController.php:155
* @route '/hris/tax-bpjs/bpjs-tk/export'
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

const bpjsTk = {
    export: Object.assign(exportMethod, exportMethod),
}

export default bpjsTk