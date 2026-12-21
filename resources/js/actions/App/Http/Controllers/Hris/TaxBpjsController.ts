import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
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
* @see \App\Http\Controllers\Hris\TaxBpjsController::download1721A1
* @see app/Http/Controllers/Hris/TaxBpjsController.php:58
* @route '/hris/tax-bpjs/1721-a1/{employee}'
*/
export const download1721A1 = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: download1721A1.url(args, options),
    method: 'get',
})

download1721A1.definition = {
    methods: ["get","head"],
    url: '/hris/tax-bpjs/1721-a1/{employee}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::download1721A1
* @see app/Http/Controllers/Hris/TaxBpjsController.php:58
* @route '/hris/tax-bpjs/1721-a1/{employee}'
*/
download1721A1.url = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return download1721A1.definition.url
            .replace('{employee}', parsedArgs.employee.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::download1721A1
* @see app/Http/Controllers/Hris/TaxBpjsController.php:58
* @route '/hris/tax-bpjs/1721-a1/{employee}'
*/
download1721A1.get = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: download1721A1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::download1721A1
* @see app/Http/Controllers/Hris/TaxBpjsController.php:58
* @route '/hris/tax-bpjs/1721-a1/{employee}'
*/
download1721A1.head = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: download1721A1.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::download1721A1
* @see app/Http/Controllers/Hris/TaxBpjsController.php:58
* @route '/hris/tax-bpjs/1721-a1/{employee}'
*/
const download1721A1Form = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: download1721A1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::download1721A1
* @see app/Http/Controllers/Hris/TaxBpjsController.php:58
* @route '/hris/tax-bpjs/1721-a1/{employee}'
*/
download1721A1Form.get = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: download1721A1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::download1721A1
* @see app/Http/Controllers/Hris/TaxBpjsController.php:58
* @route '/hris/tax-bpjs/1721-a1/{employee}'
*/
download1721A1Form.head = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: download1721A1.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

download1721A1.form = download1721A1Form

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportEbupot
* @see app/Http/Controllers/Hris/TaxBpjsController.php:73
* @route '/hris/tax-bpjs/ebupot/export'
*/
export const exportEbupot = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportEbupot.url(options),
    method: 'get',
})

exportEbupot.definition = {
    methods: ["get","head"],
    url: '/hris/tax-bpjs/ebupot/export',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportEbupot
* @see app/Http/Controllers/Hris/TaxBpjsController.php:73
* @route '/hris/tax-bpjs/ebupot/export'
*/
exportEbupot.url = (options?: RouteQueryOptions) => {
    return exportEbupot.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportEbupot
* @see app/Http/Controllers/Hris/TaxBpjsController.php:73
* @route '/hris/tax-bpjs/ebupot/export'
*/
exportEbupot.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportEbupot.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportEbupot
* @see app/Http/Controllers/Hris/TaxBpjsController.php:73
* @route '/hris/tax-bpjs/ebupot/export'
*/
exportEbupot.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: exportEbupot.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportEbupot
* @see app/Http/Controllers/Hris/TaxBpjsController.php:73
* @route '/hris/tax-bpjs/ebupot/export'
*/
const exportEbupotForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportEbupot.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportEbupot
* @see app/Http/Controllers/Hris/TaxBpjsController.php:73
* @route '/hris/tax-bpjs/ebupot/export'
*/
exportEbupotForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportEbupot.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportEbupot
* @see app/Http/Controllers/Hris/TaxBpjsController.php:73
* @route '/hris/tax-bpjs/ebupot/export'
*/
exportEbupotForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportEbupot.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

exportEbupot.form = exportEbupotForm

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportBpjsKesehatan
* @see app/Http/Controllers/Hris/TaxBpjsController.php:116
* @route '/hris/tax-bpjs/bpjs-kesehatan/export'
*/
export const exportBpjsKesehatan = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportBpjsKesehatan.url(options),
    method: 'get',
})

exportBpjsKesehatan.definition = {
    methods: ["get","head"],
    url: '/hris/tax-bpjs/bpjs-kesehatan/export',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportBpjsKesehatan
* @see app/Http/Controllers/Hris/TaxBpjsController.php:116
* @route '/hris/tax-bpjs/bpjs-kesehatan/export'
*/
exportBpjsKesehatan.url = (options?: RouteQueryOptions) => {
    return exportBpjsKesehatan.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportBpjsKesehatan
* @see app/Http/Controllers/Hris/TaxBpjsController.php:116
* @route '/hris/tax-bpjs/bpjs-kesehatan/export'
*/
exportBpjsKesehatan.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportBpjsKesehatan.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportBpjsKesehatan
* @see app/Http/Controllers/Hris/TaxBpjsController.php:116
* @route '/hris/tax-bpjs/bpjs-kesehatan/export'
*/
exportBpjsKesehatan.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: exportBpjsKesehatan.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportBpjsKesehatan
* @see app/Http/Controllers/Hris/TaxBpjsController.php:116
* @route '/hris/tax-bpjs/bpjs-kesehatan/export'
*/
const exportBpjsKesehatanForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportBpjsKesehatan.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportBpjsKesehatan
* @see app/Http/Controllers/Hris/TaxBpjsController.php:116
* @route '/hris/tax-bpjs/bpjs-kesehatan/export'
*/
exportBpjsKesehatanForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportBpjsKesehatan.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportBpjsKesehatan
* @see app/Http/Controllers/Hris/TaxBpjsController.php:116
* @route '/hris/tax-bpjs/bpjs-kesehatan/export'
*/
exportBpjsKesehatanForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportBpjsKesehatan.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

exportBpjsKesehatan.form = exportBpjsKesehatanForm

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportBpjsTk
* @see app/Http/Controllers/Hris/TaxBpjsController.php:155
* @route '/hris/tax-bpjs/bpjs-tk/export'
*/
export const exportBpjsTk = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportBpjsTk.url(options),
    method: 'get',
})

exportBpjsTk.definition = {
    methods: ["get","head"],
    url: '/hris/tax-bpjs/bpjs-tk/export',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportBpjsTk
* @see app/Http/Controllers/Hris/TaxBpjsController.php:155
* @route '/hris/tax-bpjs/bpjs-tk/export'
*/
exportBpjsTk.url = (options?: RouteQueryOptions) => {
    return exportBpjsTk.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportBpjsTk
* @see app/Http/Controllers/Hris/TaxBpjsController.php:155
* @route '/hris/tax-bpjs/bpjs-tk/export'
*/
exportBpjsTk.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportBpjsTk.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportBpjsTk
* @see app/Http/Controllers/Hris/TaxBpjsController.php:155
* @route '/hris/tax-bpjs/bpjs-tk/export'
*/
exportBpjsTk.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: exportBpjsTk.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportBpjsTk
* @see app/Http/Controllers/Hris/TaxBpjsController.php:155
* @route '/hris/tax-bpjs/bpjs-tk/export'
*/
const exportBpjsTkForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportBpjsTk.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportBpjsTk
* @see app/Http/Controllers/Hris/TaxBpjsController.php:155
* @route '/hris/tax-bpjs/bpjs-tk/export'
*/
exportBpjsTkForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportBpjsTk.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\TaxBpjsController::exportBpjsTk
* @see app/Http/Controllers/Hris/TaxBpjsController.php:155
* @route '/hris/tax-bpjs/bpjs-tk/export'
*/
exportBpjsTkForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportBpjsTk.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

exportBpjsTk.form = exportBpjsTkForm

const TaxBpjsController = { index, download1721A1, exportEbupot, exportBpjsKesehatan, exportBpjsTk }

export default TaxBpjsController