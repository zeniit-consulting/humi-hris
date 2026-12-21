import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::preview
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:24
* @route '/api/mobile/v1/payrolls/preview'
*/
export const preview = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: preview.url(options),
    method: 'get',
})

preview.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/payrolls/preview',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::preview
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:24
* @route '/api/mobile/v1/payrolls/preview'
*/
preview.url = (options?: RouteQueryOptions) => {
    return preview.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::preview
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:24
* @route '/api/mobile/v1/payrolls/preview'
*/
preview.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: preview.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::preview
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:24
* @route '/api/mobile/v1/payrolls/preview'
*/
preview.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: preview.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::preview
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:24
* @route '/api/mobile/v1/payrolls/preview'
*/
const previewForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: preview.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::preview
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:24
* @route '/api/mobile/v1/payrolls/preview'
*/
previewForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: preview.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::preview
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:24
* @route '/api/mobile/v1/payrolls/preview'
*/
previewForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: preview.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

preview.form = previewForm

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::generate
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:68
* @route '/api/mobile/v1/payrolls/generate'
*/
export const generate = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generate.url(options),
    method: 'post',
})

generate.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/payrolls/generate',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::generate
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:68
* @route '/api/mobile/v1/payrolls/generate'
*/
generate.url = (options?: RouteQueryOptions) => {
    return generate.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::generate
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:68
* @route '/api/mobile/v1/payrolls/generate'
*/
generate.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generate.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::generate
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:68
* @route '/api/mobile/v1/payrolls/generate'
*/
const generateForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generate.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::generate
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:68
* @route '/api/mobile/v1/payrolls/generate'
*/
generateForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generate.url(options),
    method: 'post',
})

generate.form = generateForm

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::save
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:84
* @route '/api/mobile/v1/payrolls/{payrollRun}/save'
*/
export const save = (args: { payrollRun: number | { id: number } } | [payrollRun: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(args, options),
    method: 'post',
})

save.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/payrolls/{payrollRun}/save',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::save
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:84
* @route '/api/mobile/v1/payrolls/{payrollRun}/save'
*/
save.url = (args: { payrollRun: number | { id: number } } | [payrollRun: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { payrollRun: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { payrollRun: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            payrollRun: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        payrollRun: typeof args.payrollRun === 'object'
        ? args.payrollRun.id
        : args.payrollRun,
    }

    return save.definition.url
            .replace('{payrollRun}', parsedArgs.payrollRun.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::save
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:84
* @route '/api/mobile/v1/payrolls/{payrollRun}/save'
*/
save.post = (args: { payrollRun: number | { id: number } } | [payrollRun: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::save
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:84
* @route '/api/mobile/v1/payrolls/{payrollRun}/save'
*/
const saveForm = (args: { payrollRun: number | { id: number } } | [payrollRun: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: save.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::save
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:84
* @route '/api/mobile/v1/payrolls/{payrollRun}/save'
*/
saveForm.post = (args: { payrollRun: number | { id: number } } | [payrollRun: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: save.url(args, options),
    method: 'post',
})

save.form = saveForm

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::history
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:97
* @route '/api/mobile/v1/payrolls/history'
*/
export const history = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: history.url(options),
    method: 'get',
})

history.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/payrolls/history',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::history
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:97
* @route '/api/mobile/v1/payrolls/history'
*/
history.url = (options?: RouteQueryOptions) => {
    return history.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::history
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:97
* @route '/api/mobile/v1/payrolls/history'
*/
history.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: history.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::history
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:97
* @route '/api/mobile/v1/payrolls/history'
*/
history.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: history.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::history
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:97
* @route '/api/mobile/v1/payrolls/history'
*/
const historyForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: history.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::history
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:97
* @route '/api/mobile/v1/payrolls/history'
*/
historyForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: history.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::history
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:97
* @route '/api/mobile/v1/payrolls/history'
*/
historyForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: history.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

history.form = historyForm

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::method1721A1
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:54
* @route '/api/mobile/v1/payrolls/1721-a1'
*/
export const method1721A1 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: method1721A1.url(options),
    method: 'get',
})

method1721A1.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/payrolls/1721-a1',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::method1721A1
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:54
* @route '/api/mobile/v1/payrolls/1721-a1'
*/
method1721A1.url = (options?: RouteQueryOptions) => {
    return method1721A1.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::method1721A1
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:54
* @route '/api/mobile/v1/payrolls/1721-a1'
*/
method1721A1.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: method1721A1.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::method1721A1
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:54
* @route '/api/mobile/v1/payrolls/1721-a1'
*/
method1721A1.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: method1721A1.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::method1721A1
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:54
* @route '/api/mobile/v1/payrolls/1721-a1'
*/
const method1721A1Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: method1721A1.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::method1721A1
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:54
* @route '/api/mobile/v1/payrolls/1721-a1'
*/
method1721A1Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: method1721A1.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PayrollController::method1721A1
* @see app/Http/Controllers/Api/Mobile/V1/PayrollController.php:54
* @route '/api/mobile/v1/payrolls/1721-a1'
*/
method1721A1Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: method1721A1.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

method1721A1.form = method1721A1Form

const payrolls = {
    preview: Object.assign(preview, preview),
    generate: Object.assign(generate, generate),
    save: Object.assign(save, save),
    history: Object.assign(history, history),
    1721A1: Object.assign(method1721A1, method1721A1),
}

export default payrolls