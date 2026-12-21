import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
import ebupot from './ebupot'
import bpjsKesehatan from './bpjs-kesehatan'
import bpjsTk from './bpjs-tk'
/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::index
* @see app/Http/Controllers/Hris/TaxBpjsController.php:24
* @route '/hris/tax-bpjs'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/hris/tax-bpjs',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::index
* @see app/Http/Controllers/Hris/TaxBpjsController.php:24
* @route '/hris/tax-bpjs'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::index
* @see app/Http/Controllers/Hris/TaxBpjsController.php:24
* @route '/hris/tax-bpjs'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::index
* @see app/Http/Controllers/Hris/TaxBpjsController.php:24
* @route '/hris/tax-bpjs'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::index
* @see app/Http/Controllers/Hris/TaxBpjsController.php:24
* @route '/hris/tax-bpjs'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::index
* @see app/Http/Controllers/Hris/TaxBpjsController.php:24
* @route '/hris/tax-bpjs'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::index
* @see app/Http/Controllers/Hris/TaxBpjsController.php:24
* @route '/hris/tax-bpjs'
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
* @see \App\Http\Controllers\Hris\TaxBpjsController::method1721A1
* @see app/Http/Controllers/Hris/TaxBpjsController.php:58
* @route '/hris/tax-bpjs/1721-a1/{employee}'
*/
export const method1721A1 = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: method1721A1.url(args, options),
    method: 'get',
})

method1721A1.definition = {
    methods: ["get","head"],
    url: '/hris/tax-bpjs/1721-a1/{employee}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::method1721A1
* @see app/Http/Controllers/Hris/TaxBpjsController.php:58
* @route '/hris/tax-bpjs/1721-a1/{employee}'
*/
method1721A1.url = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employee: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employee: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employee: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employee: typeof args.employee === 'object'
        ? args.employee.id
        : args.employee,
    }

    return method1721A1.definition.url
            .replace('{employee}', parsedArgs.employee.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::method1721A1
* @see app/Http/Controllers/Hris/TaxBpjsController.php:58
* @route '/hris/tax-bpjs/1721-a1/{employee}'
*/
method1721A1.get = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: method1721A1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::method1721A1
* @see app/Http/Controllers/Hris/TaxBpjsController.php:58
* @route '/hris/tax-bpjs/1721-a1/{employee}'
*/
method1721A1.head = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: method1721A1.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::method1721A1
* @see app/Http/Controllers/Hris/TaxBpjsController.php:58
* @route '/hris/tax-bpjs/1721-a1/{employee}'
*/
const method1721A1Form = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: method1721A1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::method1721A1
* @see app/Http/Controllers/Hris/TaxBpjsController.php:58
* @route '/hris/tax-bpjs/1721-a1/{employee}'
*/
method1721A1Form.get = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: method1721A1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::method1721A1
* @see app/Http/Controllers/Hris/TaxBpjsController.php:58
* @route '/hris/tax-bpjs/1721-a1/{employee}'
*/
method1721A1Form.head = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: method1721A1.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

method1721A1.form = method1721A1Form

const taxBpjs = {
    index: Object.assign(index, index),
    1721A1: Object.assign(method1721A1, method1721A1),
    ebupot: Object.assign(ebupot, ebupot),
    bpjsKesehatan: Object.assign(bpjsKesehatan, bpjsKesehatan),
    bpjsTk: Object.assign(bpjsTk, bpjsTk),
}

export default taxBpjs