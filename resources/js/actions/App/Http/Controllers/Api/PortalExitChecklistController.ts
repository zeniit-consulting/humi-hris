import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\PortalExitChecklistController::index
* @see app/Http/Controllers/Api/PortalExitChecklistController.php:16
* @route '/portal/exit-checklist'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/portal/exit-checklist',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalExitChecklistController::index
* @see app/Http/Controllers/Api/PortalExitChecklistController.php:16
* @route '/portal/exit-checklist'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalExitChecklistController::index
* @see app/Http/Controllers/Api/PortalExitChecklistController.php:16
* @route '/portal/exit-checklist'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalExitChecklistController::index
* @see app/Http/Controllers/Api/PortalExitChecklistController.php:16
* @route '/portal/exit-checklist'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalExitChecklistController::index
* @see app/Http/Controllers/Api/PortalExitChecklistController.php:16
* @route '/portal/exit-checklist'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalExitChecklistController::index
* @see app/Http/Controllers/Api/PortalExitChecklistController.php:16
* @route '/portal/exit-checklist'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalExitChecklistController::index
* @see app/Http/Controllers/Api/PortalExitChecklistController.php:16
* @route '/portal/exit-checklist'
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
* @see \App\Http\Controllers\Api\PortalExitChecklistController::save
* @see app/Http/Controllers/Api/PortalExitChecklistController.php:35
* @route '/portal/exit-checklist/{checklist}'
*/
export const save = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(args, options),
    method: 'post',
})

save.definition = {
    methods: ["post"],
    url: '/portal/exit-checklist/{checklist}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalExitChecklistController::save
* @see app/Http/Controllers/Api/PortalExitChecklistController.php:35
* @route '/portal/exit-checklist/{checklist}'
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
* @see \App\Http\Controllers\Api\PortalExitChecklistController::save
* @see app/Http/Controllers/Api/PortalExitChecklistController.php:35
* @route '/portal/exit-checklist/{checklist}'
*/
save.post = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalExitChecklistController::save
* @see app/Http/Controllers/Api/PortalExitChecklistController.php:35
* @route '/portal/exit-checklist/{checklist}'
*/
const saveForm = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: save.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalExitChecklistController::save
* @see app/Http/Controllers/Api/PortalExitChecklistController.php:35
* @route '/portal/exit-checklist/{checklist}'
*/
saveForm.post = (args: { checklist: number | { id: number } } | [checklist: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: save.url(args, options),
    method: 'post',
})

save.form = saveForm

const PortalExitChecklistController = { index, save }

export default PortalExitChecklistController