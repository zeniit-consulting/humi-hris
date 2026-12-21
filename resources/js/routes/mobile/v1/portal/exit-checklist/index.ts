import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\Mobile\V1\ExitChecklistController::show
* @see app/Http/Controllers/Api/Mobile/V1/ExitChecklistController.php:17
* @route '/api/mobile/v1/portal/exit-checklist'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/exit-checklist',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ExitChecklistController::show
* @see app/Http/Controllers/Api/Mobile/V1/ExitChecklistController.php:17
* @route '/api/mobile/v1/portal/exit-checklist'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ExitChecklistController::show
* @see app/Http/Controllers/Api/Mobile/V1/ExitChecklistController.php:17
* @route '/api/mobile/v1/portal/exit-checklist'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ExitChecklistController::show
* @see app/Http/Controllers/Api/Mobile/V1/ExitChecklistController.php:17
* @route '/api/mobile/v1/portal/exit-checklist'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ExitChecklistController::show
* @see app/Http/Controllers/Api/Mobile/V1/ExitChecklistController.php:17
* @route '/api/mobile/v1/portal/exit-checklist'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ExitChecklistController::show
* @see app/Http/Controllers/Api/Mobile/V1/ExitChecklistController.php:17
* @route '/api/mobile/v1/portal/exit-checklist'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ExitChecklistController::show
* @see app/Http/Controllers/Api/Mobile/V1/ExitChecklistController.php:17
* @route '/api/mobile/v1/portal/exit-checklist'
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

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ExitChecklistController::save
* @see app/Http/Controllers/Api/Mobile/V1/ExitChecklistController.php:31
* @route '/api/mobile/v1/portal/exit-checklist/{checklist}'
*/
export const save = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(args, options),
    method: 'post',
})

save.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/portal/exit-checklist/{checklist}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ExitChecklistController::save
* @see app/Http/Controllers/Api/Mobile/V1/ExitChecklistController.php:31
* @route '/api/mobile/v1/portal/exit-checklist/{checklist}'
*/
save.url = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { checklist: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { checklist: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            checklist: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        checklist: typeof args.checklist === 'object'
        ? args.checklist.id
        : args.checklist,
    }

    return save.definition.url
            .replace('{checklist}', parsedArgs.checklist.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ExitChecklistController::save
* @see app/Http/Controllers/Api/Mobile/V1/ExitChecklistController.php:31
* @route '/api/mobile/v1/portal/exit-checklist/{checklist}'
*/
save.post = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ExitChecklistController::save
* @see app/Http/Controllers/Api/Mobile/V1/ExitChecklistController.php:31
* @route '/api/mobile/v1/portal/exit-checklist/{checklist}'
*/
const saveForm = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: save.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\ExitChecklistController::save
* @see app/Http/Controllers/Api/Mobile/V1/ExitChecklistController.php:31
* @route '/api/mobile/v1/portal/exit-checklist/{checklist}'
*/
saveForm.post = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: save.url(args, options),
    method: 'post',
})

save.form = saveForm

const exitChecklist = {
    show: Object.assign(show, show),
    save: Object.assign(save, save),
}

export default exitChecklist