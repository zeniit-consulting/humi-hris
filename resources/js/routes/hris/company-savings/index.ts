import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Hris\CompanySavingController::index
* @see app/Http/Controllers/Hris/CompanySavingController.php:19
* @route '/hris/company-savings'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/hris/company-savings',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\CompanySavingController::index
* @see app/Http/Controllers/Hris/CompanySavingController.php:19
* @route '/hris/company-savings'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\CompanySavingController::index
* @see app/Http/Controllers/Hris/CompanySavingController.php:19
* @route '/hris/company-savings'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\CompanySavingController::index
* @see app/Http/Controllers/Hris/CompanySavingController.php:19
* @route '/hris/company-savings'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\CompanySavingController::index
* @see app/Http/Controllers/Hris/CompanySavingController.php:19
* @route '/hris/company-savings'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\CompanySavingController::index
* @see app/Http/Controllers/Hris/CompanySavingController.php:19
* @route '/hris/company-savings'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\CompanySavingController::index
* @see app/Http/Controllers/Hris/CompanySavingController.php:19
* @route '/hris/company-savings'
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
* @see \App\Http\Controllers\Hris\CompanySavingController::history
* @see app/Http/Controllers/Hris/CompanySavingController.php:133
* @route '/hris/company-savings/history'
*/
export const history = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: history.url(options),
    method: 'get',
})

history.definition = {
    methods: ["get","head"],
    url: '/hris/company-savings/history',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\CompanySavingController::history
* @see app/Http/Controllers/Hris/CompanySavingController.php:133
* @route '/hris/company-savings/history'
*/
history.url = (options?: RouteQueryOptions) => {
    return history.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\CompanySavingController::history
* @see app/Http/Controllers/Hris/CompanySavingController.php:133
* @route '/hris/company-savings/history'
*/
history.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: history.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\CompanySavingController::history
* @see app/Http/Controllers/Hris/CompanySavingController.php:133
* @route '/hris/company-savings/history'
*/
history.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: history.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\CompanySavingController::history
* @see app/Http/Controllers/Hris/CompanySavingController.php:133
* @route '/hris/company-savings/history'
*/
const historyForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: history.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\CompanySavingController::history
* @see app/Http/Controllers/Hris/CompanySavingController.php:133
* @route '/hris/company-savings/history'
*/
historyForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: history.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\CompanySavingController::history
* @see app/Http/Controllers/Hris/CompanySavingController.php:133
* @route '/hris/company-savings/history'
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
* @see \App\Http\Controllers\Hris\CompanySavingController::adjust
* @see app/Http/Controllers/Hris/CompanySavingController.php:98
* @route '/hris/company-savings/{employee}/adjust'
*/
export const adjust = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: adjust.url(args, options),
    method: 'post',
})

adjust.definition = {
    methods: ["post"],
    url: '/hris/company-savings/{employee}/adjust',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\CompanySavingController::adjust
* @see app/Http/Controllers/Hris/CompanySavingController.php:98
* @route '/hris/company-savings/{employee}/adjust'
*/
adjust.url = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return adjust.definition.url
            .replace('{employee}', parsedArgs.employee.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\CompanySavingController::adjust
* @see app/Http/Controllers/Hris/CompanySavingController.php:98
* @route '/hris/company-savings/{employee}/adjust'
*/
adjust.post = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: adjust.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\CompanySavingController::adjust
* @see app/Http/Controllers/Hris/CompanySavingController.php:98
* @route '/hris/company-savings/{employee}/adjust'
*/
const adjustForm = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: adjust.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\CompanySavingController::adjust
* @see app/Http/Controllers/Hris/CompanySavingController.php:98
* @route '/hris/company-savings/{employee}/adjust'
*/
adjustForm.post = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: adjust.url(args, options),
    method: 'post',
})

adjust.form = adjustForm

const companySavings = {
    index: Object.assign(index, index),
    history: Object.assign(history, history),
    adjust: Object.assign(adjust, adjust),
}

export default companySavings